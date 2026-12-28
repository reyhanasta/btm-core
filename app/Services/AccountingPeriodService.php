<?php

namespace App\Services;

use App\Exceptions\BtmException;
use App\Legacy\IbsSettings;
use App\Legacy\LegacyLock;
use App\Models\BtmSetting;
use App\Models\Perkiraan;

/**
 * Tutup buku / kunci periode: posting jurnal CLS (menihilkan akun PENDAPATAN & BIAYA
 * ke akun laba ditahan) lalu menyimpan tanggal kunci di btm_settings.
 */
class AccountingPeriodService
{
    public function __construct(
        private readonly IbsSettings $settings,
        private readonly JournalService $journal,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array<string, mixed> */
    public function status(): array
    {
        return [
            'lock_date' => BtmSetting::get('accounting_period_lock'),
            'effective_cutoff' => $this->settings->transactionCutoffDate(),
            'closing_account' => $this->settings->labaDitahanAccount(),
            'today' => date('Y-m-d'),
            'preview' => $this->preview(),
        ];
    }

    /** @return array{rows: list<array<string, mixed>>, total_pendapatan: float, total_biaya: float, laba_bersih: float} */
    public function preview(): array
    {
        // Subquery self-join tidak diizinkan MySQL saat LOCK TABLES; filter leaf di PHP.
        $parentCodes = Perkiraan::query()
            ->whereNotNull('kode_induk')
            ->pluck('kode_induk')
            ->map(fn ($value): string => trim((string) $value))
            ->flip();

        $rows = Perkiraan::query()
            ->whereIn('type_perk', ['PENDAPATAN', 'BIAYA'])
            ->where('level_perk', '>', 0)
            ->where(fn ($query) => $query->whereNull('g_or_d')->orWhere('g_or_d', '<>', 'G'))
            ->orderBy('kode_perk')
            ->get(['kode_perk', 'nama_perk', 'type_perk', 'saldo_akhir'])
            ->reject(fn (Perkiraan $row): bool => $parentCodes->has(trim((string) $row->kode_perk)))
            ->map(fn (Perkiraan $row): array => [
                'kode_perk' => (string) $row->kode_perk,
                'nama_perk' => (string) $row->nama_perk,
                'type_perk' => (string) $row->type_perk,
                'saldo_akhir' => round((float) $row->saldo_akhir, 2),
            ])
            ->filter(fn (array $row): bool => abs($row['saldo_akhir']) > 0.005)
            ->values();

        $pendapatan = round((float) $rows->where('type_perk', 'PENDAPATAN')->sum('saldo_akhir'), 2);
        $biaya = round((float) $rows->where('type_perk', 'BIAYA')->sum('saldo_akhir'), 2);

        return [
            'rows' => array_values($rows->all()),
            'total_pendapatan' => $pendapatan,
            'total_biaya' => $biaya,
            'laba_bersih' => round($pendapatan - $biaya, 2),
        ];
    }

    public function lock(string $date, int $userId): void
    {
        $this->assertValidPeriodDate($date);

        BtmSetting::put('accounting_period_lock', $date);

        $this->audit->record(
            event: 'accounting.period.lock',
            description: "Kunci periode sampai {$date}",
            properties: ['lock_date' => $date],
            logName: 'accounting',
        );
    }

    /**
     * @return array{master_id: int, closed_accounts: int, laba_bersih: float}
     */
    public function close(string $date, int $userId): array
    {
        $this->assertValidPeriodDate($date);

        return LegacyLock::run(['transaksi_master', 'transaksi_detail', 'perkiraan'], function () use ($date, $userId) {
            $preview = $this->preview();
            if ($preview['rows'] === []) {
                throw new BtmException('Tidak ada saldo pendapatan/biaya yang perlu ditutup.');
            }

            $retainedCode = $this->settings->labaDitahanAccount();
            $retained = Perkiraan::query()->where('kode_perk', $retainedCode)->first();
            if (! $retained) {
                throw new BtmException("Akun laba ditahan {$retainedCode} tidak ditemukan di COA.");
            }
            if (strtoupper(trim((string) $retained->g_or_d)) === 'G') {
                throw new BtmException("Akun laba ditahan {$retainedCode} adalah akun grup; gunakan akun detail.");
            }

            $lines = [];
            foreach ($preview['rows'] as $row) {
                $kode = $row['kode_perk'];
                $saldo = (float) $row['saldo_akhir'];
                $amount = round(abs($saldo), 2);
                if ($amount <= 0) {
                    continue;
                }

                if ($row['type_perk'] === 'PENDAPATAN') {
                    // Saldo normal kredit: tutup dengan debet akun pendapatan, kredit laba ditahan.
                    if ($saldo > 0) {
                        $lines[] = ['kode_perk' => $kode, 'debet' => $amount, 'kredit' => 0];
                        $lines[] = ['kode_perk' => $retainedCode, 'debet' => 0, 'kredit' => $amount];
                    } else {
                        $lines[] = ['kode_perk' => $kode, 'debet' => 0, 'kredit' => $amount];
                        $lines[] = ['kode_perk' => $retainedCode, 'debet' => $amount, 'kredit' => 0];
                    }
                } else {
                    // Saldo normal debet (BIAYA): tutup dengan kredit akun biaya, debet laba ditahan.
                    if ($saldo > 0) {
                        $lines[] = ['kode_perk' => $kode, 'debet' => 0, 'kredit' => $amount];
                        $lines[] = ['kode_perk' => $retainedCode, 'debet' => $amount, 'kredit' => 0];
                    } else {
                        $lines[] = ['kode_perk' => $kode, 'debet' => $amount, 'kredit' => 0];
                        $lines[] = ['kode_perk' => $retainedCode, 'debet' => 0, 'kredit' => $amount];
                    }
                }
            }

            if ($lines === []) {
                throw new BtmException('Tidak ada saldo pendapatan/biaya yang perlu ditutup.');
            }

            $masterId = $this->journal->post(
                null,
                'CLS',
                $date,
                "Tutup Buku per {$date}",
                $lines,
                $userId,
                null,
                'CLS',
            );

            BtmSetting::put('accounting_period_lock', $date);

            $this->audit->record(
                event: 'accounting.period.close',
                description: "Tutup buku per {$date}",
                properties: [
                    'lock_date' => $date,
                    'master_id' => $masterId,
                    'closed_accounts' => count($preview['rows']),
                    'laba_bersih' => $preview['laba_bersih'],
                ],
                logName: 'accounting',
            );

            return [
                'master_id' => $masterId,
                'closed_accounts' => count($preview['rows']),
                'laba_bersih' => $preview['laba_bersih'],
            ];
        });
    }

    private function assertValidPeriodDate(string $date): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new BtmException('Format tanggal harus YYYY-MM-DD.');
        }

        if ($date > date('Y-m-d')) {
            throw new BtmException('Tanggal tutup buku tidak boleh melebihi hari ini.');
        }

        $existingLock = trim((string) BtmSetting::get('accounting_period_lock', ''));
        if ($existingLock !== '' && $date <= $existingLock) {
            throw new BtmException("Periode sampai {$existingLock} sudah ditutup/dikunci.");
        }

        $cutoff = $this->settings->transactionCutoffDate();
        if ($cutoff !== null && $date <= $cutoff) {
            throw new BtmException("Tanggal tutup buku harus setelah tutup buku IBS {$cutoff}.");
        }
    }
}
