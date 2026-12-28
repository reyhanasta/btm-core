<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

/**
 * Tabel legacy `tab_produk` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $kode_produk
 * @property string|null $deskripsi_produk
 * @property float|null $suku_bunga_default
 * @property float|null $pph_default
 * @property string|null $kode_perk_hutang_pokok
 * @property string|null $kode_perk_hutang_bunga
 * @property string|null $kode_perk_biaya_bunga
 * @property string|null $kode_perk_pajak_bunga
 * @property string|null $kode_perk_pend_adm
 * @property string|null $kode_perk_pend_penutupan
 * @property float|null $setoran_minimum_default
 * @property float|null $saldo_minimum_default
 * @property string|null $type_bunga
 * @property float|null $saldo_min_bunga
 * @property float|null $adm_per_bulan
 * @property float|null $saldo_akhir_temp1
 * @property float|null $saldo_akhir_temp2
 * @property float|null $saldo_akhir_temp3
 * @property float|null $saldo_akhir_temp4
 * @property float|null $saldo_akhir_temp5
 * @property string|null $tanggal_temp1
 * @property int|null $jml_rekening_temp
 * @property float|null $persen_temp
 * @property string|null $tanggal_temp2
 * @property string|null $kode_perk_kas
 * @property string|null $methode_hitung_bunga
 * @property int|null $format_buku
 * @property int|null $format_kartu
 * @property float|null $adm_penutupan
 * @property string|null $kode_simpanan
 * @property string|null $no_rekening_temp
 * @property string|null $jenis
 * @property float|null $total_simpanan_pokok
 * @property float|null $potongan
 * @property float|null $min_kena_pajak
 * @property float|null $adm_tab_pasif
 * @property int|null $jkw_tab_pasif
 */
class TabProduk extends LegacyModel
{
    protected $table = 'tab_produk';

    protected $primaryKey = 'kode_produk';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_produk' => LegacyTextCast::class];
    }
}
