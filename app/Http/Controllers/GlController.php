<?php

namespace App\Http\Controllers;

use App\Models\Perkiraan;
use App\Support\LegacyText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class GlController extends Controller
{
    public function neracaPercobaan(): Response
    {
        $rows = Perkiraan::query()
            ->orderBy('kode_perk')
            ->get([
                'kode_perk', 'nama_perk', 'kode_induk', 'level_perk', 'type_perk',
                'saldo_awal', 'saldo_debet', 'saldo_kredit', 'saldo_akhir',
            ]);

        return Inertia::render('gl/neraca-percobaan', [
            'rows' => $rows,
        ]);
    }

    public function bukuBesar(Request $request): Response
    {
        [$dari, $sampai] = $this->periode($request);
        $kodePerk = trim((string) $request->query('kode_perk', ''));

        $akun = Perkiraan::query()->orderBy('kode_perk')->get(['kode_perk', 'nama_perk']);
        $perkiraan = null;
        $rows = [];

        if ($kodePerk !== '') {
            $akunRow = Perkiraan::query()->find($kodePerk);

            if ($akunRow) {
                $perkiraan = [
                    'kode_perk' => $akunRow->kode_perk,
                    'nama_perk' => $akunRow->nama_perk,
                    'type_perk' => $akunRow->type_perk,
                    'saldo_akhir' => (float) $akunRow->saldo_akhir,
                ];

                $raw = DB::connection('legacy')
                    ->table('transaksi_detail as d')
                    ->join('transaksi_master as m', 'm.trans_id', '=', 'd.master_id')
                    ->where('d.kode_perk', $kodePerk)
                    ->whereBetween('m.tgl_trans', [$dari, $sampai])
                    ->orderBy('d.trans_id')
                    ->limit(2000)
                    ->get([
                        'd.trans_id', 'd.master_id', 'm.tgl_trans', 'm.kode_jurnal',
                        'm.modul_id_source', 'm.trans_id_source', 'm.uraian', 'd.debet', 'd.kredit',
                    ]);

                $saldo = 0.0;
                foreach ($raw as $r) {
                    $debet = (float) $r->debet;
                    $kredit = (float) $r->kredit;
                    $saldo = round($saldo + $debet - $kredit, 2);

                    $rows[] = [
                        'trans_id' => (int) $r->trans_id,
                        'master_id' => (int) $r->master_id,
                        'tgl_trans' => $r->tgl_trans,
                        'kode_jurnal' => $r->kode_jurnal,
                        'modul' => $r->modul_id_source,
                        'trans_id_source' => (int) $r->trans_id_source,
                        'uraian' => LegacyText::fromLatin($r->uraian),
                        'debet' => $debet,
                        'kredit' => $kredit,
                        'saldo' => $saldo,
                    ];
                }
            }
        }

        return Inertia::render('gl/buku-besar', [
            'akun' => $akun,
            'kode_perk' => $kodePerk,
            'perkiraan' => $perkiraan,
            'dari' => $dari,
            'sampai' => $sampai,
            'rows' => $rows,
        ]);
    }

    public function jurnal(Request $request): Response
    {
        [$dari, $sampai] = $this->periode($request);

        $masters = DB::connection('legacy')
            ->table('transaksi_master')
            ->whereBetween('tgl_trans', [$dari, $sampai])
            ->orderByDesc('trans_id')
            ->paginate(25)
            ->withQueryString();

        $ids = collect($masters->items())->pluck('trans_id')->all();

        $details = DB::connection('legacy')
            ->table('transaksi_detail')
            ->whereIn('master_id', $ids)
            ->orderBy('trans_id')
            ->get()
            ->groupBy('master_id');

        $masters->through(function ($m) use ($details) {
            return [
                'trans_id' => (int) $m->trans_id,
                'tgl_trans' => $m->tgl_trans,
                'kode_jurnal' => $m->kode_jurnal,
                'no_bukti' => $m->no_bukti,
                'uraian' => LegacyText::fromLatin($m->uraian),
                'modul' => $m->modul_id_source,
                'trans_id_source' => (int) $m->trans_id_source,
                'userid' => (int) $m->userid,
                'details' => collect($details[$m->trans_id] ?? [])->map(fn ($d) => [
                    'trans_id' => (int) $d->trans_id,
                    'kode_perk' => $d->kode_perk,
                    'debet' => (float) $d->debet,
                    'kredit' => (float) $d->kredit,
                ])->values()->all(),
            ];
        });

        return Inertia::render('gl/jurnal', [
            'masters' => $masters,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function periode(Request $request): array
    {
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');

        $valid = fn (string $t) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $t);

        return [
            $valid($dari) ? $dari : date('Y-m-01'),
            $valid($sampai) ? $sampai : date('Y-m-d'),
        ];
    }
}
