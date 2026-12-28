<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

/**
 * Tabel legacy `kre_integrasi` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $kode_integrasi
 * @property string|null $deskripsi_integrasi
 * @property string|null $type_kredit_default
 * @property string|null $kode_perk_kredit
 * @property string|null $kode_perk_provisi
 * @property string|null $kode_perk_materai
 * @property string|null $kode_perk_notariel
 * @property string|null $kode_perk_premi
 * @property string|null $kode_perk_adm_lainnya
 * @property string|null $kode_perk_bunga
 * @property string|null $kode_perk_denda
 * @property float|null $saldo_akhir_temp1
 * @property float|null $saldo_akhir_temp2
 * @property float|null $saldo_akhir_temp3
 * @property float|null $saldo_akhir_temp4
 * @property float|null $saldo_akhir_temp5
 * @property string|null $tanggal_temp1
 * @property string|null $tanggal_temp2
 * @property int|null $jml_rekening_temp
 * @property float|null $persen_temp
 * @property string|null $kode_perk_kas
 * @property string|null $kode_perk_bunga_yad
 * @property string|null $kode_perk_biaya_bunga
 * @property string|null $kode_perk_titipan_angsuran
 * @property float|null $bunga_yad
 * @property string|null $kode_perk_ppap
 * @property string|null $kode_perk_adm_angsuran
 * @property string|null $kode_perk_potongan1
 * @property string|null $kode_perk_potongan2
 * @property string|null $kode_perk_potongan3
 * @property string|null $kode_perk_pend_bunga_debius
 * @property string|null $kode_perk_pend_provisi
 * @property string|null $kode_perk_margin_ditangguhkan
 * @property string|null $kode_perk_persediaan
 * @property string|null $kode_perk_bunga_administratif
 * @property string|null $kode_perk_pokok_administratif
 * @property string|null $kode_perk_tawab
 */
class KreIntegrasi extends LegacyModel
{
    protected $table = 'kre_integrasi';

    protected $primaryKey = 'kode_integrasi';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_integrasi' => LegacyTextCast::class];
    }
}
