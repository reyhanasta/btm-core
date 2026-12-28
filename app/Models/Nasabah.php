<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Tabel legacy `nasabah` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $nasabah_id
 * @property string|null $nama_nasabah
 * @property string|null $alamat
 * @property string|null $telpon
 * @property string|null $jenis_kelamin
 * @property string|null $tempatlahir
 * @property string|null $tgllahir
 * @property string|null $jenis_id
 * @property string|null $no_id
 * @property string|null $keterangan
 * @property string|null $kode_group1
 * @property string|null $kode_group2
 * @property string|null $kode_group3
 * @property string|null $kode_agama
 * @property string|null $desa
 * @property string|null $kecamatan
 * @property string|null $kota_kab
 * @property string|null $propinsi
 * @property string|null $waris_nama
 * @property string|null $waris_alamat
 * @property string|null $waris_telp
 * @property string|null $verifikasi
 * @property string|null $hp
 * @property string|null $tgl_register
 * @property string|null $photo
 * @property string|null $tandatangan
 * @property string|null $nama_ibu_kandung
 * @property string|null $nama_alias
 * @property string|null $npwp
 * @property string|null $status_gelar
 * @property string|null $ket_status
 * @property string|null $jenis_debitur
 * @property string|null $tempat_badan_usaha
 * @property string|null $tgl_akte_awal
 * @property string|null $no_akte_awal
 * @property string|null $no_paspor
 * @property string|null $kodepos
 * @property string|null $din
 * @property string|null $kode_kantor
 * @property int|null $userid
 * @property string|null $waris_tgl_lahir
 * @property string|null $waris_sex
 * @property string|null $waris_hub
 * @property string|null $waris2_nama
 * @property string|null $waris2_alamat
 * @property string|null $waris2_tgl_lahir
 * @property string|null $waris2_sex
 * @property string|null $waris2_hub
 * @property string|null $waris3_nama
 * @property string|null $waris3_alamat
 * @property string|null $waris3_tgl_lahir
 * @property string|null $waris3_sex
 * @property string|null $waris3_hub
 * @property string|null $alamat_ktp
 * @property string|null $alamat_surat
 * @property string|null $email
 * @property string|null $alamat_kantor
 * @property string|null $nama_kantor
 * @property string|null $nama_instansi
 * @property string|null $telpon_kantor
 * @property string|null $kode_area
 * @property string|null $negara_domisili
 * @property string|null $gol_debitur
 * @property string|null $sandi_pekerjaan
 * @property string|null $tempat_bekerja
 * @property string|null $bidang_usaha
 * @property string|null $hub_dgn_bank
 * @property string|null $langgar_bmpk
 * @property string|null $lampaui_bmpk
 * @property string|null $masa_berlaku_ktp
 * @property string|null $tujuan_pembukaan_rekening_tab
 * @property float|null $penghasilan_utama
 * @property string|null $kode_sumber_penghasilan
 * @property string|null $kode_pemasukan_per_bulan
 * @property string|null $kode_frek_pemasukan_per_bulan
 * @property string|null $kode_pengeluaran_per_bulan
 * @property string|null $kode_frek_pengeluaran_per_bulan
 * @property string|null $kode_sumber_dana_untuk_setoran
 * @property string|null $tujuan_penggunaan_dana
 * @property string|null $nasabah_alternatif
 * @property string|null $nama_nasabah_sid
 * @property string|null $nama_suami_atau_istri
 * @property string|null $tgl_lahir_suami_atau_istri
 * @property string|null $tgl_pernikahan_suami_atau_istri
 * @property string|null $hobi
 * @property string|null $nama_anak1
 * @property string|null $tgl_lahir_anak1
 * @property string|null $nama_anak2
 * @property string|null $tgl_lahir_anak2
 * @property string|null $nama_anak3
 * @property string|null $tgl_lahir_anak3
 * @property string|null $nama_anak4
 * @property string|null $tgl_lahir_anak4
 * @property string|null $nama_anak5
 * @property string|null $tgl_lahir_anak5
 * @property string|null $nama_anak6
 * @property string|null $tgl_lahir_anak6
 * @property string|null $nama_anak7
 * @property string|null $tgl_lahir_anak7
 * @property string|null $nama_perusahaan
 * @property string|null $alamat_perusahaan
 * @property string|null $telpon_perusahaan
 * @property string|null $fax_perusahaan
 * @property string|null $nama_pejabat1
 * @property string|null $tempat_lahir_pejabat1
 * @property string|null $tgl_lahir_pejabat1
 * @property string|null $alamat_pejabat1
 * @property string|null $telpon_pejabat1
 * @property string|null $nama_pejabat2
 * @property string|null $tempat_lahir_pejabat2
 * @property string|null $tgl_lahir_pejabat2
 * @property string|null $alamat_pejabat2
 * @property string|null $telpon_pejabat2
 * @property string|null $kode_group4
 * @property string|null $kode_group5
 * @property string|null $alamat2
 * @property string|null $flag_sid
 * @property string|null $no_rek_bank
 */
class Nasabah extends LegacyModel
{
    use LogsActivity;

    protected $table = 'nasabah';

    protected $primaryKey = 'nasabah_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'nama_nasabah' => LegacyTextCast::class,
            'alamat' => LegacyTextCast::class,
            'alamat_ktp' => LegacyTextCast::class,
            'alamat_surat' => LegacyTextCast::class,
            'tempatlahir' => LegacyTextCast::class,
            'keterangan' => LegacyTextCast::class,
            'desa' => LegacyTextCast::class,
            'kecamatan' => LegacyTextCast::class,
            'kota_kab' => LegacyTextCast::class,
            'propinsi' => LegacyTextCast::class,
            'nama_kantor' => LegacyTextCast::class,
            'tempat_bekerja' => LegacyTextCast::class,
            'tujuan_pembukaan_rekening_tab' => LegacyTextCast::class,
            'tujuan_penggunaan_dana' => LegacyTextCast::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('nasabah')
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Nasabah dibuat',
                'updated' => 'Nasabah diperbarui',
                'deleted' => 'Nasabah dihapus',
                default => $eventName,
            });
    }

    /** @return HasMany<Tabung, $this> */
    public function tabung(): HasMany
    {
        return $this->hasMany(Tabung::class, 'nasabah_id', 'nasabah_id');
    }

    /** @return HasMany<Kredit, $this> */
    public function kredit(): HasMany
    {
        return $this->hasMany(Kredit::class, 'nasabah_id', 'nasabah_id');
    }
}
