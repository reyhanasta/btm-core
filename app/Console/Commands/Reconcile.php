<?php

namespace App\Console\Commands;

use App\Models\TabunganAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rekonsiliasi integritas jurnal (menutup risiko non-atomik MyISAM):
 *  1. master tanpa detail (dalam range tgl) & detail yatim (MASTER_ID tanpa master)
 *  2. per MASTER_ID: |sum(debet) - sum(kredit)| > 0.005 (dalam range tgl)
 *  3. my_id_generator.NEXT_ID harus > max(TABTRANS_ID, KRETRANS_ID, TRANS_ID)
 *
 * Exit code 0 = bersih, 1 = ada temuan.
 */
class Reconcile extends Command
{
    protected $signature = 'btm:reconcile {--dari= : Tanggal awal Y-m-d (default awal bulan ini)} {--sampai= : Tanggal akhir Y-m-d (default hari ini)}';

    protected $description = 'Cek keseimbangan jurnal, orphan, dan sequence id pada DB legacy';

    public function handle(): int
    {
        $dari = (string) ($this->option('dari') ?: date('Y-m-01'));
        $sampai = (string) ($this->option('sampai') ?: date('Y-m-d'));

        foreach (['dari' => $dari, 'sampai' => $sampai] as $nama => $nilai) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
                $this->error("Format --{$nama} harus YYYY-MM-DD.");

                return self::FAILURE;
            }
        }

        $conn = DB::connection('legacy');
        $temuan = 0;

        $this->info("Rekonsiliasi jurnal {$dari} s.d. {$sampai}");

        // --- 1a. Master tanpa detail (range tgl) ---
        $masterTanpaDetail = $conn->table('transaksi_master as m')
            ->leftJoin('transaksi_detail as d', 'd.master_id', '=', 'm.trans_id')
            ->whereBetween('m.tgl_trans', [$dari, $sampai])
            ->whereNull('d.trans_id')
            ->orderBy('m.trans_id')
            ->pluck('m.trans_id')
            ->all();
        $this->line('Master tanpa detail: '.count($masterTanpaDetail).($masterTanpaDetail ? ' ['.implode(', ', array_slice($masterTanpaDetail, 0, 10)).']' : ''));
        $temuan += count($masterTanpaDetail);

        // --- 1b. Detail yatim (MASTER_ID tanpa master) dalam jendela id periode ---
        // Id global monotonic (my_id_generator): detail yang dibuat pada periode ini
        // punya MASTER_ID di antara min/max TRANS_ID master periode ini.
        // (Legacy DB menyimpan orphan historis dari tahun-tahun lama — bukan temuan periode.)
        $rentang = $conn->table('transaksi_master')
            ->whereBetween('tgl_trans', [$dari, $sampai])
            ->selectRaw('MIN(trans_id) AS min_id, MAX(trans_id) AS max_id')
            ->first();

        $detailYatim = 0;
        if ($rentang && $rentang->min_id !== null) {
            $detailYatim = (int) $conn->table('transaksi_detail as d')
                ->leftJoin('transaksi_master as m', 'm.trans_id', '=', 'd.master_id')
                ->whereNull('m.trans_id')
                ->whereBetween('d.master_id', [(int) $rentang->min_id, (int) $rentang->max_id])
                ->count();
        }
        $this->line("Detail yatim (tanpa master) dalam periode: {$detailYatim}");
        $temuan += $detailYatim;

        // --- 2. Jurnal tidak seimbang per master (range tgl) ---
        $tidakSeimbang = $conn->select(
            'SELECT d.master_id, SUM(d.debet) AS total_debet, SUM(d.kredit) AS total_kredit
               FROM transaksi_detail d
               INNER JOIN transaksi_master m ON m.trans_id = d.master_id
              WHERE m.tgl_trans BETWEEN ? AND ?
              GROUP BY d.master_id
             HAVING ABS(SUM(d.debet) - SUM(d.kredit)) > 0.005
              ORDER BY d.master_id',
            [$dari, $sampai],
        );
        $this->line('Jurnal tidak seimbang: '.count($tidakSeimbang));
        foreach (array_slice($tidakSeimbang, 0, 10) as $row) {
            $this->line("  master_id={$row->master_id} debet={$row->total_debet} kredit={$row->total_kredit}");
        }
        $temuan += count($tidakSeimbang);

        // --- 3. Audit tabungan aplikasi → transaksi legacy harus ada ---
        $audits = TabunganAudit::query()
            ->where('status', 'success')
            ->whereNotNull('tabtrans_id')
            ->get(['id', 'tabtrans_id', 'tabtrans_id_masuk', 'kuitansi']);

        $auditIds = $audits->pluck('tabtrans_id')->filter()->unique()->values()->all();
        $existingIds = $auditIds === []
            ? []
            : $conn->table('tabtrans')->whereIn('tabtrans_id', $auditIds)->pluck('tabtrans_id')->map(fn ($id) => (int) $id)->all();
        $auditTanpaTabtrans = $audits->filter(fn (TabunganAudit $audit) => ! in_array((int) $audit->tabtrans_id, $existingIds, true));
        $this->line('Audit tabungan tanpa transaksi: '.$auditTanpaTabtrans->count());
        $temuan += $auditTanpaTabtrans->count();

        $masterIds = $auditIds === []
            ? []
            : $conn->table('transaksi_master')
                ->where('kode_jurnal', 'TAB')
                ->whereIn('trans_id_source', $auditIds)
                ->pluck('trans_id_source')
                ->map(fn ($id) => (int) $id)
                ->all();
        $auditTanpaJurnal = $audits->filter(fn (TabunganAudit $audit) => ! in_array((int) $audit->tabtrans_id, $masterIds, true));
        $this->line('Audit tabungan tanpa jurnal: '.$auditTanpaJurnal->count());
        $temuan += $auditTanpaJurnal->count();

        // --- 4. Sequence id ---
        $nextId = (int) ($conn->table('my_id_generator')->value('next_id') ?? 0);
        $maxTab = (int) ($conn->table('tabtrans')->max('tabtrans_id') ?? 0);
        $maxKre = (int) ($conn->table('kretrans')->max('kretrans_id') ?? 0);
        $maxTrx = (int) ($conn->table('transaksi_master')->max('trans_id') ?? 0);
        $maxDetail = (int) ($conn->table('transaksi_detail')->max('trans_id') ?? 0);
        $maxId = max($maxTab, $maxKre, $maxTrx, $maxDetail);

        // NEXT_ID = id terakhir yang diterbitkan; tidak boleh tertinggal di belakang id yang sudah terpakai
        if ($nextId < $maxId) {
            $this->warn("Sequence id tertinggal: NEXT_ID={$nextId}, max id terpakai={$maxId}");
            $temuan++;
        } else {
            $this->line("Sequence id ok: NEXT_ID={$nextId} >= max id={$maxId}");
        }

        if ($temuan > 0) {
            $this->error("Rekonsiliasi menemukan {$temuan} masalah.");

            return self::FAILURE;
        }

        $this->info('Rekonsiliasi bersih.');

        return self::SUCCESS;
    }
}
