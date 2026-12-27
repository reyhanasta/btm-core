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
     * @return array{
     *     stats: array{
     *         saldo_kas: float,
     *         total_tabungan: float,
     *         outstanding_kredit: float,
     *         jumlah_nasabah: int,
     *         rekening_tabungan_aktif: int,
     *         kredit_aktif: int,
     *         arus_neto_tabungan: float,
     *         pendapatan_hari_ini: float,
     *         rincian: array<string, array{count: int, total: float}>,
     *     },
     *     hariIni: string,
     *     today: string,
     * }
     */
    public function overview(?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $cashAccount = BtmSetting::get('kas_perk_tunai', '1010101');
        $cashAccounts = array_values(array_unique([$cashAccount, '1010102']));

        // my_kode_trans legacy: 100 = setoran, 200 = penarikan (tabtrans);
        // 100 = pencairan/realisasi, 300 = angsuran (kretrans).
        $tabunganTrans = DB::connection('legacy')->table('tabtrans')
            ->where('tgl_trans', $date)
            ->selectRaw('COUNT(CASE WHEN my_kode_trans = 100 THEN 1 END) AS setoran_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN my_kode_trans = 100 THEN pokok END), 0) AS setoran_total')
            ->selectRaw('COUNT(CASE WHEN my_kode_trans = 200 THEN 1 END) AS penarikan_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN my_kode_trans = 200 THEN pokok END), 0) AS penarikan_total')
            ->selectRaw('COALESCE(SUM(adm), 0) AS adm_total')
            ->first();

        $kreditTrans = DB::connection('legacy')->table('kretrans')
            ->where('tgl_trans', $date)
            ->selectRaw('COUNT(CASE WHEN my_kode_trans = 100 THEN 1 END) AS realisasi_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN my_kode_trans = 100 THEN pokok END), 0) AS realisasi_total')
            ->selectRaw('COUNT(CASE WHEN my_kode_trans = 300 THEN 1 END) AS angsuran_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN my_kode_trans = 300 THEN pokok + bunga + denda END), 0) AS angsuran_total')
            ->selectRaw('COALESCE(SUM(COALESCE(bunga, 0) + COALESCE(denda, 0) + COALESCE(provisi, 0) + COALESCE(materai, 0) + COALESCE(premi, 0) + COALESCE(notariel, 0) + COALESCE(adm_lainnya, 0)), 0) AS pendapatan_total')
            ->first();

        return [
            'stats' => [
                'saldo_kas' => (float) Perkiraan::query()->whereIn('kode_perk', $cashAccounts)->sum('saldo_akhir'),
                'total_tabungan' => (float) Tabung::query()->where('status', 1)->sum('saldo_akhir'),
                'outstanding_kredit' => (float) Kredit::query()->where('status', 1)->sum('pokok_saldo_akhir'),
                'jumlah_nasabah' => Nasabah::query()->count(),
                'rekening_tabungan_aktif' => Tabung::query()->where('status', 1)->count(),
                'kredit_aktif' => Kredit::query()->where('status', 1)->count(),
                'arus_neto_tabungan' => (float) ($tabunganTrans->setoran_total ?? 0) - (float) ($tabunganTrans->penarikan_total ?? 0),
                'pendapatan_hari_ini' => (float) ($tabunganTrans->adm_total ?? 0) + (float) ($kreditTrans->pendapatan_total ?? 0),
                'rincian' => [
                    'setoran' => [
                        'count' => (int) ($tabunganTrans->setoran_count ?? 0),
                        'total' => (float) ($tabunganTrans->setoran_total ?? 0),
                    ],
                    'penarikan' => [
                        'count' => (int) ($tabunganTrans->penarikan_count ?? 0),
                        'total' => (float) ($tabunganTrans->penarikan_total ?? 0),
                    ],
                    'pembiayaan_realisasi' => [
                        'count' => (int) ($kreditTrans->realisasi_count ?? 0),
                        'total' => (float) ($kreditTrans->realisasi_total ?? 0),
                    ],
                    'pembiayaan_angsuran' => [
                        'count' => (int) ($kreditTrans->angsuran_count ?? 0),
                        'total' => (float) ($kreditTrans->angsuran_total ?? 0),
                    ],
                ],
            ],
            'hariIni' => $date,
            'today' => date('Y-m-d'),
        ];
    }
}
