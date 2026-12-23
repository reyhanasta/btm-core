<?php

namespace App\Services;

use App\Models\BtmSetting;

/**
 * Pengaturan data pihak SPP yang disimpan di btm_settings (key-value)
 * dan dipakai sebagai nilai awal pada form SPP.
 */
class SppPihakService
{
    /** @var array<string, string> */
    private const SETTING_DEFAULTS = [
        'spp_pihak_pemberi_biaya' => '',
        'spp_pihak_dibayarkan_oleh' => '',
        'spp_pihak_dibuat_oleh' => '',
    ];

    /**
     * @return array<string, string> Nilai efektif semua kunci pengaturan pihak SPP.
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
     * Nilai awal (nama pihak) untuk form SPP. Debitur selalu diinput manual.
     *
     * @return array{pemberiBiaya: string, dibayarkanOleh: string, dibuatOleh: string}
     */
    public function defaults(): array
    {
        $values = $this->currentValues();

        return [
            'pemberiBiaya' => $values['spp_pihak_pemberi_biaya'],
            'dibayarkanOleh' => $values['spp_pihak_dibayarkan_oleh'],
            'dibuatOleh' => $values['spp_pihak_dibuat_oleh'],
        ];
    }

    /**
     * @param  array{pemberi_biaya: string, dibayarkan_oleh: string, dibuat_oleh: string}  $data
     */
    public function update(array $data): void
    {
        BtmSetting::put('spp_pihak_pemberi_biaya', trim($data['pemberi_biaya']));
        BtmSetting::put('spp_pihak_dibayarkan_oleh', trim($data['dibayarkan_oleh']));
        BtmSetting::put('spp_pihak_dibuat_oleh', trim($data['dibuat_oleh']));
    }
}
