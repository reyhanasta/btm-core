<?php

namespace App\Legacy;

use App\Exceptions\BtmException;
use Illuminate\Support\Facades\DB;

/**
 * Pembaca parameter legacy IBS (tabel ussi_sys.sys_mysysid) yang menentukan
 * perilaku transaksi tabungan: verifikasi, backdate, dan tutup buku.
 *
 * Nilai override dipakai oleh test agar perilaku parameter bisa diuji
 * tanpa mengubah DB sys produksi.
 */
class IbsSettings
{
    /** @var array<string, ?string> */
    private array $overrides;

    /** @var array<string, ?string>|null */
    private ?array $values = null;

    /** @var array<string, array<string, ?string>>|null */
    private ?array $rows = null;

    /**
     * @param  array<string, ?string>  $overrides
     */
    public function __construct(array $overrides = [])
    {
        $this->overrides = $overrides;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, $this->overrides)) {
            $value = $this->overrides[$key];
        } else {
            $value = $this->values()[$key] ?? null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? $default : $trimmed;
    }

    public function tabVerifikasiRekening(): string
    {
        return $this->verificationFlag($this->get('TAB_VERIFIKASI_REKENING', 'OTOMATIS'));
    }

    public function tabVerifikasiTransaksi(): string
    {
        return $this->verificationFlag($this->get('TAB_VERIFIKASI_TRANSAKSI', 'OTOMATIS'));
    }

    public function tabBackdateAllowed(): bool
    {
        return strtoupper((string) $this->get('TAB_TRANSAKSI_BACK_DATE', 'YA')) === 'YA';
    }

    public function transactionCutoffDate(): ?string
    {
        $dates = [];

        if (strtoupper((string) $this->get('SYS_AKTIF_TUTUP_TRANSAKSI', 'TIDAK')) === 'YA') {
            $date = $this->parseDate($this->get('SYS_TANGGAL_TUTUP_TRANSAKSI'));
            if ($date !== null) {
                $dates[] = $date;
            }
        }

        if (strtoupper((string) $this->get('SYS_AKTIF_TUTUP_TRANSAKSI_BULANAN', 'TIDAK')) === 'YA') {
            $date = $this->parseDate($this->get('SYS_TANGGAL_TUTUP_TRANSAKSI_BULANAN'));
            if ($date !== null) {
                $dates[] = $date;
            }
        }

        return $dates === [] ? null : max($dates);
    }

    public function assertTransactionDate(string $tgl, string $label = 'Transaksi'): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)
            || ! checkdate((int) substr($tgl, 5, 2), (int) substr($tgl, 8, 2), (int) substr($tgl, 0, 4))) {
            throw new BtmException('Format tanggal harus YYYY-MM-DD.');
        }

        $today = date('Y-m-d');

        if ($tgl > $today) {
            throw new BtmException("{$label} tanggal {$tgl} tidak boleh melebihi hari ini.");
        }

        $cutoff = $this->transactionCutoffDate();
        if ($cutoff !== null && $tgl <= $cutoff) {
            throw new BtmException("{$label} tanggal {$tgl} ditolak — tutup buku IBS sudah sampai {$cutoff}.");
        }

        if ($tgl < $today && ! $this->tabBackdateAllowed()) {
            throw new BtmException("{$label} backdate ({$tgl}) tidak diizinkan oleh parameter IBS TAB_TRANSAKSI_BACK_DATE.");
        }
    }

    public function templateForBranch(string $branchCode): ?string
    {
        $row = $this->row('TAB_TEMPLATE_NO_REKENING');
        if ($row === null) {
            return null;
        }

        $prefix = $branchCode.'-';

        foreach (['keyvalue', 'keyvalue1', 'keyvalue2', 'keyvalue3'] as $column) {
            $value = trim((string) ($row[$column] ?? ''));
            if ($value !== '' && str_starts_with($value, $prefix)) {
                return $value;
            }
        }

        return null;
    }

    private function verificationFlag(?string $mode): string
    {
        return strtoupper(trim((string) $mode)) === 'MANUAL' ? '0' : '1';
    }

    /**
     * @return array<string, ?string>
     */
    private function values(): array
    {
        if ($this->values === null) {
            try {
                $this->values = DB::connection('sys')
                    ->table('sys_mysysid')
                    ->pluck('keyvalue', 'keyname')
                    ->map(fn ($value): ?string => $value === null ? null : trim((string) $value))
                    ->all();
            } catch (\Throwable) {
                $this->values = [];
            }
        }

        return $this->values;
    }

    /**
     * @return array<string, ?string>|null
     */
    private function row(string $key): ?array
    {
        if ($this->rows === null) {
            $this->rows = [];
            try {
                foreach (DB::connection('sys')->table('sys_mysysid')
                    ->whereIn('keyname', ['TAB_TEMPLATE_NO_REKENING'])
                    ->get(['keyname', 'keyvalue', 'keyvalue1', 'keyvalue2', 'keyvalue3']) as $row) {
                    $this->rows[(string) $row->keyname] = [
                        'keyvalue' => $row->keyvalue !== null ? trim((string) $row->keyvalue) : null,
                        'keyvalue1' => $row->keyvalue1 !== null ? trim((string) $row->keyvalue1) : null,
                        'keyvalue2' => $row->keyvalue2 !== null ? trim((string) $row->keyvalue2) : null,
                        'keyvalue3' => $row->keyvalue3 !== null ? trim((string) $row->keyvalue3) : null,
                    ];
                }
            } catch (\Throwable) {
                $this->rows = [];
            }
        }

        return $this->rows[$key] ?? null;
    }

    private function parseDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m)
            && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        return null;
    }
}
