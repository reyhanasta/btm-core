<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Tabel legacy `tabung` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $no_rekening
 * @property string|null $no_alternatif
 * @property string|null $nasabah_id
 * @property string|null $kode_produk
 * @property string|null $kode_bi_pemilik
 * @property float|null $suku_bunga
 * @property float|null $persen_pph
 * @property string|null $tgl_register
 * @property float|null $saldo_akhir
 * @property float|null $saldo_efektif_bln_ini
 * @property float|null $suku_bunga_efektif_bln_ini
 * @property float|null $bunga_bln_ini
 * @property float|null $pajak_bln_ini
 * @property float|null $adm_bln_ini
 * @property string|null $kode_group1
 * @property string|null $kode_group2
 * @property string|null $kode_group3
 * @property string|null $keterangan
 * @property float|null $minimum
 * @property string|null $last_tgl_adm
 * @property float|null $setoran_minimum
 * @property string|null $tgl_jt
 * @property float|null $setoran_per_bln
 * @property int|null $jkw
 * @property string|null $last_tgl_trans
 * @property int|null $abp
 * @property int|null $baris_buku
 * @property int|null $baris_kartu
 * @property int|null $baris_buku_alt
 * @property int|null $baris_kartu_alt
 * @property string|null $verifikasi
 * @property float|null $migrasi_saldo_awal
 * @property int|null $status
 * @property float|null $setoran_wajib
 * @property float|null $adm_per_bln
 * @property string|null $status_efektif_bln_ini
 * @property float|null $saldo_akhir_temp1
 * @property float|null $saldo_akhir_temp2
 * @property float|null $saldo_akhir_temp3
 * @property float|null $saldo_akhir_temp4
 * @property float|null $saldo_akhir_temp5
 * @property string|null $tanggal_temp1
 * @property string|null $tanggal_temp2
 * @property float|null $persen_pph_efektif_bln_ini
 * @property string|null $tanggal_temp3
 * @property string|null $tanggal_temp4
 * @property string|null $tanggal_temp5
 * @property string|null $no_rek_jam_kredit
 * @property float|null $saldo_jam_kredit
 * @property float|null $bunga_nasabah
 * @property float|null $bunga_promosi
 * @property string|null $kode_kantor
 * @property string|null $kode_integrasi
 * @property string|null $no_rekening_baru
 * @property int|null $userid
 * @property float|null $setoran_awal
 * @property int|null $p2p_status
 * @property float|null $target_nominal
 * @property int|null $jml_undian
 * @property string|null $norek_tab_program
 * @property float|null $saldo_akhir_titipan_bunga
 * @property float|null $migrasi_saldo_awal_titipan
 * @property float|null $tunggakan_setoran
 * @property float|null $saldo_seharusnya
 * @property int|null $ft_tunggakan
 * @property float|null $saldo_penyesuaian
 * @property string|null $kode_bi_lokasi
 * @property float|null $potongan_tabungan
 * @property float|null $potongan_sp
 * @property float|null $potongan_sw
 * @property float|null $potongan_ss
 * @property float|null $potongan_lainnya
 * @property float|null $saldo_titipan_pokok
 * @property float|null $migrasi_saldo_titipan_pokok
 * @property float|null $setoran_insentif_per_bln
 * @property float|null $migrasi_titipan_bunga_ks
 * @property float|null $saldo_titipan_bunga_ks
 * @property float|null $potongan_tab
 * @property float|null $adm_tab_pasif_bln_ini
 * @property string|null $nama_nasabah atribut hasil join ke nasabah, bukan kolom tabel ini
 */
class Tabung extends LegacyModel
{
    use LogsActivity;

    protected $table = 'tabung';

    protected $primaryKey = 'no_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tabungan')
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Rekening tabungan dibuat',
                'updated' => 'Rekening tabungan diperbarui',
                'deleted' => 'Rekening tabungan dihapus',
                default => $eventName,
            });
    }

    /** @return BelongsTo<Nasabah, $this> */
    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id', 'nasabah_id');
    }

    /** @return HasMany<Tabtrans, $this> */
    public function trans(): HasMany
    {
        return $this->hasMany(Tabtrans::class, 'no_rekening', 'no_rekening');
    }

    /** @return BelongsTo<TabProduk, $this> */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(TabProduk::class, 'kode_produk', 'kode_produk');
    }

    protected function casts(): array
    {
        return ['keterangan' => LegacyTextCast::class];
    }
}
