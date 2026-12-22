<?php

namespace App\Services;

use App\Models\BtmSetting;
use App\Models\Kredit;
use App\Models\Nasabah;
use App\Models\Perkiraan;
use App\Models\Tabung;
use Illuminate\Support\Facades\DB;

/**
 * Ringskasan angka dashboard dari data operasional legacy.
 */
class DashboardService
{
    /**
     * @return array{stats: array<string, mixed>, hariIni: string}
     */
    public function overview(?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $cashAccount = BtmSetting::get('kas_perk_tunai', '1010101');
        $cashAccounts = array_values(array_unique([$cashAccount, '1010102']));

        $perModule = DB::connection('legacy')->table('transaksi_master')
            ->where('tgl_trans', $date)
            ->selectRaw('modul_id_source, COUNT(*) AS c')
            ->groupBy('modul_id_source')
            ->pluck('c', 'modul_id_source');

        return [
            'stats' => [
                'saldo_kas' => (float) Perkiraan::query()->whereIn('kode_perk', $cashAccounts)->sum('saldo_akhir'),
                'total_tabungan' => (float) Tabung::query()->where('status', 1)->sum('saldo_akhir'),
                'outstanding_kredit' => (float) Kredit::query()->where('status', 1)->sum('pokok_saldo_akhir'),
                'jumlah_nasabah' => Nasabah::query()->count(),
                'rekening_tabungan_aktif' => Tabung::query()->where('status', 1)->count(),
                'kredit_aktif' => Kredit::query()->where('status', 1)->count(),
                'transaksi_hari_ini' => [
                    'total' => (int) $perModule->sum(),
                    'TAB' => (int) ($perModule['TAB'] ?? 0),
                    'KRE' => (int) ($perModule['KRE'] ?? 0),
                ],
            ],
            'hariIni' => $date,
        ];
    }
}
