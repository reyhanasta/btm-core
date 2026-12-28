<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

/**
 * Tabel legacy `kre_produk` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $kode_produk
 * @property string|null $deskripsi_produk
 * @property string|null $type_kredit_default
 * @property string|null $kode_perk_kredit
 * @property string|null $kode_perk_provisi
 * @property string|null $kode_perk_materai
 * @property string|null $kode_perk_notariel
 * @property string|null $kode_perk_premi
 * @property string|null $kode_perk_adm_lainnya
 * @property string|null $kode_perk_bunga
 * @property string|null $kode_perk_denda
 * @property string|null $kode_perk_bunga_yad
 * @property string|null $kode_perk_biaya_bunga
 * @property string|null $kode_perk_titipan_angsuran
 * @property string|null $kode_perk_ppap
 * @property string|null $kode_perk_kas
 */
class KreProduk extends LegacyModel
{
    protected $table = 'kre_produk';

    protected $primaryKey = 'kode_produk';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_produk' => LegacyTextCast::class];
    }
}
