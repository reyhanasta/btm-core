<?php

namespace App\Legacy;

use App\Exceptions\BtmException;
use App\Models\BtmSetting;
use Illuminate\Support\Facades\DB;

/**
 * Pembaca parameter legacy IBS (tabel ussi_sys.sys_mysysid) yang menentukan
 * perilaku transaksi tabungan: verifikasi, backdate, dan tutup buku.
 *
 * Produksi IBS menyimpan nilai aktif pada kolom KEYVALUE1 (KEYVALUE masih
 * berisi default/demo vendor; lihat snapshot rengat-sys 17-12-2026).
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

    public function cssVerifikasiData(): string
    {
        return $this->verificationFlag($this->get('CSS_VERIFIKASI_DATA', 'OTOMATIS'));
    }

    public function tabBackdateAllowed(): bool
    {
        return strtoupper((string) $this->get('TAB_TRANSAKSI_BACK_DATE', 'TIDAK')) === 'YA';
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

        $accountingLock = $this->accountingPeriodLock();
        if ($accountingLock !== null) {
            $dates[] = $accountingLock;
        }

        return $dates === [] ? null : max($dates);
    }

    /** Tanggal kunci periode dari setting aplikasi (btm_core.btm_settings). */
    public function accountingPeriodLock(): ?string
    {
        try {
            return $this->parseDate(BtmSetting::get('accounting_period_lock'));
        } catch (\Throwable) {
            return null;
        }
    }

    /** Kode akun laba ditahan tujuan jurnal tutup buku (ACC_KODE_PERK_LABA_TAHUN_LALU). */
    public function labaDitahanAccount(): string
    {
        return (string) ($this->get('ACC_KODE_PERK_LABA_TAHUN_LALU', '30104') ?? '30104');
    }

    /** Validasi tanggal tidak melebihi hari ini dan tidak masuk periode tutup buku. */
    public function assertPeriodOpen(string $tgl, string $label = 'Transaksi'): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)
            || ! checkdate((int) substr($tgl, 5, 2), (int) substr($tgl, 8, 2), (int) substr($tgl, 0, 4))) {
            throw new BtmException('Format tanggal harus YYYY-MM-DD.');
        }

        if ($tgl > date('Y-m-d')) {
            throw new BtmException("{$label} tanggal {$tgl} tidak boleh melebihi hari ini.");
        }

        $cutoff = $this->transactionCutoffDate();
        if ($cutoff !== null && $tgl <= $cutoff) {
            throw new BtmException("{$label} tanggal {$tgl} ditolak — tutup buku IBS sudah sampai {$cutoff}.");
        }
    }

    public function assertTransactionDate(string $tgl, string $label = 'Transaksi'): void
    {
        $this->assertPeriodOpen($tgl, $label);

        if ($tgl < date('Y-m-d') && ! $this->tabBackdateAllowed()) {
            throw new BtmException("{$label} backdate ({$tgl}) tidak diizinkan oleh parameter IBS TAB_TRANSAKSI_BACK_DATE.");
        }
    }

    public function templateForBranch(string $branchCode): ?string
    {
        $value = $this->get('TAB_TEMPLATE_NO_REKENING');
        if ($value === null || ! str_starts_with($value, $branchCode.'-')) {
            return null;
        }

        return $value;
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
                    ->pluck('keyvalue1', 'keyname')
                    ->map(fn ($value): ?string => $value === null ? null : trim((string) $value))
                    ->all();
            } catch (\Throwable) {
                $this->values = [];
            }
        }

        return $this->values;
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
