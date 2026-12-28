<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel legacy `kretrans` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property int $kretrans_id
 * @property string|null $tgl_trans
 * @property string|null $no_rekening
 * @property int|null $my_kode_trans
 * @property string|null $kuitansi
 * @property int|null $angsuran_ke
 * @property float|null $pokok
 * @property float|null $bunga
 * @property float|null $denda
 * @property float|null $provisi
 * @property float|null $materai
 * @property float|null $premi
 * @property float|null $notariel
 * @property float|null $adm_lainnya
 * @property float|null $tabungan
 * @property string|null $keterangan
 * @property string|null $verifikasi
 * @property int|null $userid
 * @property string|null $kode_trans
 * @property string|null $no_rekening_tabungan
 * @property int|null $kretrans_tag
 * @property string|null $tob
 * @property int|null $debius
 * @property string|null $pelunasan
 * @property string|null $accrual
 * @property string|null $kolek
 * @property int|null $otorisasi
 * @property int|null $flag
 * @property string|null $kode_kantor
 * @property string|null $kode_perk_ob
 * @property string|null $kode_perk_rak
 * @property int|null $posted_to_gl
 * @property int|null $counter_sign
 * @property float|null $bunga_yad
 * @property int|null $trans_id_source
 * @property string|null $modul_id_source
 * @property string|null $rek_tab_premi
 * @property string|null $rek_tab_notariel
 * @property string|null $kode_kolektor
 * @property float|null $potongan1
 * @property float|null $potongan2
 * @property float|null $potongan3
 * @property string|null $rek_tab_potongan1
 * @property string|null $rek_tab_potongan2
 * @property string|null $rek_tab_potongan3
 * @property float|null $suku_bunga
 * @property int|null $jkw
 * @property string|null $print_kartu
 * @property string|null $jam
 * @property string|null $ip_add
 * @property string|null $flag_pelunasan
 * @property float|null $jml_pinjaman_lama
 * @property float|null $jml_provisi_lama
 * @property float|null $suku_bunga_lama
 */
class Kretrans extends LegacyModel
{
    protected $table = 'kretrans';

    protected $primaryKey = 'kretrans_id';

    public $incrementing = false;

    /** @return BelongsTo<Kredit, $this> */
    public function kredit(): BelongsTo
    {
        return $this->belongsTo(Kredit::class, 'no_rekening', 'no_rekening');
    }

    protected function casts(): array
    {
        return ['keterangan' => LegacyTextCast::class];
    }
}
