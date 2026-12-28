<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Exceptions\UnbalancedJournalException;
use App\Legacy\IbsSettings;
use App\Legacy\LegacyLock;
use App\Models\Perkiraan;
use Illuminate\Support\Collection;

/**
 * Jurnal umum manual (kode_jurnal JU, modul GL) mengikuti konvensi produksi IBS.
 */
class ManualJournalService
{
    public function __construct(
        private readonly JournalService $journal,
        private readonly IbsSettings $settings,
        private readonly AuditLogger $audit,
    ) {}

    /** @return Collection<int, Perkiraan> */
    public function postableAccounts(): Collection
    {
        return Perkiraan::query()
            ->where(fn ($query) => $query->whereNull('g_or_d')->orWhere('g_or_d', '<>', 'G'))
            ->orderBy('kode_perk')
            ->get(['kode_perk', 'nama_perk']);
    }

    /**
     * @param  array<string, mixed>  $in
     */
    public function post(array $in, int $userId): int
    {
        $tgl = trim((string) ($in['tanggal'] ?? ''));
        $uraian = trim((string) ($in['uraian'] ?? ''));
        $noBukti = trim((string) ($in['no_bukti'] ?? ''));

        if ($uraian === '') {
            throw new BtmException('Uraian jurnal wajib diisi.');
        }

        $this->settings->assertPeriodOpen($tgl, 'Jurnal manual');

        $lines = [];
        foreach (($in['lines'] ?? []) as $index => $line) {
            $kode = trim((string) ($line['kode_perk'] ?? ''));
            $debet = round((float) ($line['debet'] ?? 0), 2);
            $kredit = round((float) ($line['kredit'] ?? 0), 2);

            if ($kode === '' && $debet === 0.0 && $kredit === 0.0) {
                continue;
            }
            if ($kode === '') {
                throw new BtmException('Kode perkiraan baris '.($index + 1).' wajib diisi.');
            }
            if ($debet < 0 || $kredit < 0) {
                throw new BtmException('Nilai debet/kredit tidak boleh negatif.');
            }
            if ($debet > 0 && $kredit > 0) {
                throw new BtmException('Baris '.($index + 1).' hanya boleh berisi debet atau kredit.');
            }
            if ($debet === 0.0 && $kredit === 0.0) {
                throw new BtmException('Baris '.($index + 1).' harus memiliki nilai debet atau kredit lebih dari 0.');
            }

            $lines[] = ['kode_perk' => $kode, 'debet' => $debet, 'kredit' => $kredit];
        }

        if (count($lines) < 2) {
            throw new BtmException('Jurnal manual minimal terdiri dari 2 baris.');
        }

        $sumDebet = array_sum(array_column($lines, 'debet'));
        $sumKredit = array_sum(array_column($lines, 'kredit'));
        if (abs($sumDebet - $sumKredit) > 0.005) {
            throw UnbalancedJournalException::make($sumDebet, $sumKredit);
        }

        return LegacyLock::run(['transaksi_master', 'transaksi_detail', 'perkiraan'], function () use ($lines, $tgl, $uraian, $noBukti, $userId, $sumDebet) {
            $codes = array_values(array_unique(array_column($lines, 'kode_perk')));
            $accounts = Perkiraan::query()
                ->whereIn('kode_perk', $codes)
                ->get()
                ->keyBy(fn (Perkiraan $row): string => trim((string) $row->kode_perk));

            foreach ($codes as $code) {
                $account = $accounts->get($code);
                if (! $account) {
                    throw new BtmException("Kode perkiraan {$code} tidak ditemukan di COA.");
                }
                if (strtoupper(trim((string) $account->g_or_d)) === 'G') {
                    throw new BtmException("Akun {$code} adalah akun grup dan tidak dapat diposting langsung.");
                }
            }

            $masterId = $this->journal->post(
                null,
                'GL',
                $tgl,
                $uraian,
                $lines,
                $userId,
                $noBukti === '' ? null : $noBukti,
                'JU',
            );

            $this->audit->record(
                event: 'accounting.journal.post',
                description: "Posting jurnal umum #{$masterId}",
                properties: [
                    'master_id' => $masterId,
                    'tanggal' => $tgl,
                    'uraian' => $uraian,
                    'total' => round($sumDebet, 2),
                    'lines' => count($lines),
                ],
                logName: 'accounting',
            );

            return $masterId;
        });
    }
}
