<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\BtmSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan perhitungan (master biaya) yang dipakai ulang, mis. oleh form SPP.
 * Disimpan di tabel btm_settings (key-value).
 */
class CalculationController extends Controller
{
    /** @var array<string, string> Kunci btm_settings beserta nilai defaultnya. */
    private const SETTING_DEFAULTS = [
        'spp_biaya_adm' => '0',
        'spp_biaya_provisi_percent' => '0',
        'spp_biaya_materai' => '0',
        'spp_fee_materai' => '0',
    ];

    public function edit(): Response
    {
        return Inertia::render('settings/calculation', [
            'values' => self::currentValues(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'biaya_adm' => ['required', 'numeric', 'min:0'],
            'biaya_provisi_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'biaya_materai' => ['required', 'numeric', 'min:0'],
            'fee_materai' => ['required', 'numeric', 'min:0'],
        ]);

        BtmSetting::put('spp_biaya_adm', (string) $data['biaya_adm']);
        BtmSetting::put('spp_biaya_provisi_percent', (string) $data['biaya_provisi_percent']);
        BtmSetting::put('spp_biaya_materai', (string) $data['biaya_materai']);
        BtmSetting::put('spp_fee_materai', (string) $data['fee_materai']);

        return redirect()
            ->route('calculation.edit')
            ->with('success', 'Pengaturan perhitungan tersimpan.');
    }

    /** @return array<string, string> Nilai efektif semua kunci pengaturan perhitungan. */
    public static function currentValues(): array
    {
        $values = [];

        foreach (self::SETTING_DEFAULTS as $name => $default) {
            $values[$name] = (string) BtmSetting::get($name, $default);
        }

        return $values;
    }

    /** Nilai default (angka) untuk form SPP. */
    public static function sppFeeDefaults(): array
    {
        $values = self::currentValues();

        return [
            'biayaAdm' => (float) $values['spp_biaya_adm'],
            'biayaProvisiPercent' => (float) $values['spp_biaya_provisi_percent'],
            'biayaMaterai' => (float) $values['spp_biaya_materai'],
            'feeMaterai' => (float) $values['spp_fee_materai'],
        ];
    }
}
