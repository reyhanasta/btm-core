<?php

namespace App\Http\Controllers;

use App\Models\BtmSetting;
use App\Models\Kredit;
use App\Models\Nasabah;
use App\Models\Perkiraan;
use App\Models\Tabung;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $kasPerk = BtmSetting::get('kas_perk_tunai', '1010101');
        $akunKas = array_values(array_unique([$kasPerk, '1010102']));

        $hariIni = date('Y-m-d');
        $perModul = DB::connection('legacy')->table('transaksi_master')
            ->where('tgl_trans', $hariIni)
            ->selectRaw('modul_id_source, COUNT(*) AS c')
            ->groupBy('modul_id_source')
            ->pluck('c', 'modul_id_source');

        return Inertia::render('dashboard', [
            'stats' => [
                'saldo_kas' => (float) Perkiraan::query()->whereIn('kode_perk', $akunKas)->sum('saldo_akhir'),
                'total_tabungan' => (float) Tabung::query()->where('status', 1)->sum('saldo_akhir'),
                'outstanding_kredit' => (float) Kredit::query()->where('status', 1)->sum('pokok_saldo_akhir'),
                'jumlah_nasabah' => Nasabah::query()->count(),
                'rekening_tabungan_aktif' => Tabung::query()->where('status', 1)->count(),
                'kredit_aktif' => Kredit::query()->where('status', 1)->count(),
                'transaksi_hari_ini' => [
                    'total' => (int) $perModul->sum(),
                    'TAB' => (int) ($perModul['TAB'] ?? 0),
                    'KRE' => (int) ($perModul['KRE'] ?? 0),
                ],
            ],
            'hariIni' => $hariIni,
        ]);
    }
}
