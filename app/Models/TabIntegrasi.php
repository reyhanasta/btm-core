<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

/**
 * Tabel legacy `tab_integrasi` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $kode_integrasi
 * @property string|null $deskripsi_integrasi
 * @property float|null $suku_bunga_default
 * @property float|null $pph_default
 * @property string|null $kode_perk_hutang_pokok
 * @property string|null $kode_perk_hutang_bunga
 * @property string|null $kode_perk_biaya_bunga
 * @property string|null $kode_perk_pajak_bunga
 * @property string|null $kode_perk_kas
 * @property string|null $kode_perk_pend_adm
 * @property string|null $kode_perk_pend_penutupan
 * @property string|null $kode_perk_kewajiban_segera
 * @property string|null $kode_perk_insentif
 * @property string|null $kode_perk_bunga_ks
 * @property float|null $setoran_minimum_default
 * @property float|null $saldo_minimum_default
 * @property float|null $saldo_min_bunga
 * @property float|null $adm_per_bulan
 * @property string|null $type_bunga
 * @property string|null $kode_kantor
 */
class TabIntegrasi extends LegacyModel
{
    protected $table = 'tab_integrasi';

    protected $primaryKey = 'kode_integrasi';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_integrasi' => LegacyTextCast::class];
    }
}
