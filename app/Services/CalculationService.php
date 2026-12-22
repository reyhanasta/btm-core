<?php

namespace App\Services;

use App\Models\BtmSetting;

/**
 * Pengaturan perhitungan (master biaya) yang disimpan di btm_settings (key-value).
 */
class CalculationService
{
    /** @var array<string, string> */
    private const SETTING_DEFAULTS = [
        'spp_biaya_adm' => '0',
        'spp_biaya_provisi_percent' => '0',
        'spp_biaya_materai' => '0',
        'spp_fee_materai' => '0',
        'spp_no_akad' => '',
    ];

    /**
     * @return array<string, string> Nilai efektif semua kunci pengaturan perhitungan.
     */
    public function currentValues(): array
    {
        $values = [];

        foreach (self::SETTING_DEFAULTS as $name => $default) {
            $values[$name] = (string) BtmSetting::get($name, $default);
        }

        return $values;
    }

    /**
     * Nilai default (angka) untuk form SPP.
     *
     * @return array{biayaAdm: float, biayaProvisiPercent: float, biayaMaterai: float, feeMaterai: float}
     */
    public function feeDefaults(): array
    {
        $values = $this->currentValues();

        return [
            'biayaAdm' => (float) $values['spp_biaya_adm'],
            'biayaProvisiPercent' => (float) $values['spp_biaya_provisi_percent'],
            'biayaMaterai' => (float) $values['spp_biaya_materai'],
            'feeMaterai' => (float) $values['spp_fee_materai'],
        ];
    }

    /**
     * @param  array{biaya_adm: float|int|string, biaya_provisi_percent: float|int|string, biaya_materai: float|int|string, fee_materai: float|int|string, no_akad: float|int|string}  $data
     */
    public function update(array $data): void
    {
        BtmSetting::put('spp_biaya_adm', (string) $data['biaya_adm']);
        BtmSetting::put('spp_biaya_provisi_percent', (string) $data['biaya_provisi_percent']);
        BtmSetting::put('spp_biaya_materai', (string) $data['biaya_materai']);
        BtmSetting::put('spp_fee_materai', (string) $data['fee_materai']);
        BtmSetting::put('spp_no_akad', (string) (int) $data['no_akad']);
    }

    /** Nomor akad berikutnya dari setting (string digit, kosong bila belum diatur). */
    public function nextNoAkad(): string
    {
        return (string) BtmSetting::get('spp_no_akad', '');
    }
}
