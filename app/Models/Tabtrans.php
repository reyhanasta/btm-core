<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel legacy `tabtrans` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property int $tabtrans_id
 * @property string|null $tgl_trans
 * @property string|null $no_rekening
 * @property string|null $kode_trans
 * @property int|null $my_kode_trans
 * @property float|null $pokok
 * @property float|null $adm
 * @property string|null $kuitansi
 * @property int|null $userid
 * @property string|null $keterangan
 * @property string|null $verifikasi
 * @property string|null $modul_id_source
 * @property int|null $trans_id_source
 * @property string|null $tob
 * @property string|null $print_buku
 * @property string|null $print_kartu
 * @property int|null $tabtrans_tag
 * @property string|null $sandi_trans
 * @property int|null $otorisasi
 * @property int|null $flag
 * @property string|null $kode_perk_ob
 * @property string|null $kode_perk_rak
 * @property string|null $no_rekening_vs
 * @property int|null $posted_to_gl
 * @property string|null $kode_kolektor
 * @property string|null $kode_kantor
 * @property int|null $counter_sign
 * @property float|null $adm_penutupan
 * @property int|null $common_id
 * @property float|null $titipan_bunga
 * @property string|null $jam
 * @property string|null $ip_add
 * @property string|null $flag_insentif
 * @property string|null $flag_jt
 * @property string|null $nama_nasabah atribut hasil join ke nasabah, bukan kolom tabel ini
 */
class Tabtrans extends LegacyModel
{
    protected $table = 'tabtrans';

    protected $primaryKey = 'tabtrans_id';

    public $incrementing = false;

    /** @return BelongsTo<Tabung, $this> */
    public function tabung(): BelongsTo
    {
        return $this->belongsTo(Tabung::class, 'no_rekening', 'no_rekening');
    }

    protected function casts(): array
    {
        return ['keterangan' => LegacyTextCast::class];
    }
}
