<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Tabel legacy `kredit` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $no_rekening
 * @property string|null $no_alternatif
 * @property string|null $nasabah_id
 * @property string|null $penjamin
 * @property string|null $pekerjaan_penjamin
 * @property string|null $alamat_penjamin
 * @property string|null $bi_gol_penjamin
 * @property string|null $bi_sifat
 * @property string|null $bi_jenis_penggunaan
 * @property string|null $bi_gol_debitur
 * @property string|null $bi_sektor_ekonomi
 * @property float|null $jml_pinjaman
 * @property float|null $jml_mark_up
 * @property float|null $suku_bunga_per_tahun
 * @property string|null $satuan_waktu_angsuran
 * @property int|null $periode_angsuran
 * @property int|null $jml_angsuran
 * @property string|null $kode_integrasi
 * @property string|null $type_kredit
 * @property string|null $tgl_realisasi
 * @property string|null $tgl_jatuh_tempo
 * @property float|null $provisi
 * @property float|null $tabungan
 * @property float|null $materai
 * @property float|null $premi
 * @property float|null $notariel
 * @property float|null $adm_lainnya
 * @property string|null $kode_group1
 * @property string|null $kode_group2
 * @property string|null $kode_group3
 * @property string|null $keterangan
 * @property float|null $migrasi_pokok_saldo_awal
 * @property float|null $migrasi_bunga_saldo_awal
 * @property float|null $migrasi_bunga_tunggakan_awal
 * @property float|null $migrasi_denda_tunggakan_awal
 * @property float|null $migrasi_admin_tunggakan_awal
 * @property float|null $pokok_saldo_akhir
 * @property float|null $bunga_saldo_akhir
 * @property int|null $userid
 * @property string|null $norek_tabungan
 * @property string|null $verifikasi
 * @property int|null $tgl_tagihan
 * @property int|null $status
 * @property float|null $perc_denda
 * @property float|null $adm_per_bln
 * @property int|null $kolektibilitas
 * @property string|null $nama_pasangan
 * @property string|null $alamat_pasangan
 * @property string|null $pekerjaan_pasangan
 * @property string|null $status_pasangan
 * @property string|null $jenis_agunan
 * @property int|null $kuantum_agunan
 * @property string|null $ikatan_agunan
 * @property float|null $nilai_taksasi_agunan
 * @property string|null $kode_asuransi
 * @property float|null $nilai_asuransi
 * @property string|null $agunan_id1
 * @property string|null $agunan_id2
 * @property string|null $agunan_id3
 * @property string|null $agunan_id4
 * @property string|null $is_advance
 * @property float|null $saldo_akhir_temp1
 * @property float|null $saldo_akhir_temp2
 * @property float|null $saldo_akhir_temp3
 * @property float|null $saldo_akhir_temp4
 * @property float|null $saldo_akhir_temp5
 * @property float|null $saldo_akhir_temp6
 * @property float|null $saldo_akhir_temp7
 * @property float|null $saldo_akhir_temp8
 * @property float|null $saldo_akhir_temp9
 * @property float|null $saldo_akhir_temp10
 * @property float|null $saldo_akhir_temp11
 * @property float|null $saldo_akhir_temp12
 * @property float|null $saldo_akhir_temp13
 * @property float|null $saldo_akhir_temp14
 * @property int|null $jml_angsuran_temp1
 * @property int|null $jml_angsuran_temp2
 * @property int|null $jml_angsuran_temp3
 * @property int|null $jml_angsuran_temp4
 * @property string|null $tanggal_temp1
 * @property string|null $tanggal_temp2
 * @property string|null $type_kolek
 * @property int|null $ft_pokok_temp1
 * @property int|null $ft_bunga_temp1
 * @property string|null $kolektibilitas_temp
 * @property int|null $grace_period
 * @property string|null $norek_tawab
 * @property string|null $kode_sumber_dana
 * @property float|null $potongan_pokok
 * @property float|null $potongan_bunga
 * @property float|null $potongan_tabungan
 * @property int|null $potongan_angs_ke
 * @property string|null $agunan_id5
 * @property int|null $debius
 * @property string|null $agunan_desc
 * @property string|null $tgl_lunas
 * @property float|null $potongan_denda
 * @property string|null $photo_lokasi
 * @property string|null $photo_jaminan
 * @property int|null $rechedulling
 * @property float|null $saldo_awal_provisi
 * @property float|null $nomin_yad
 * @property float|null $bunga_yad
 * @property float|null $tunggakan_bunga
 * @property float|null $mig_tunggakan_bunga
 * @property float|null $saldo_awal_pyd
 * @property string|null $kode_kantor
 * @property float|null $saldo_akhir_provisi
 * @property float|null $amortisasi_bln_ini
 * @property float|null $koreksi_saldo_akhir_provisi
 * @property string|null $tgl_debius
 * @property float|null $saldo_debius
 * @property float|null $simp_yg_dijaminkan
 * @property float|null $persen_dijaminkan
 * @property float|null $nisbah_peminjam
 * @property float|null $nisbah_lembaga
 * @property float|null $nisbah_proyeksi
 * @property float|null $saldo_penyesuaian
 * @property string|null $cad_kodpfo
 * @property string|null $cad
 * @property string|null $cad2
 * @property string|null $kode_produk
 * @property string|null $no_rekening_baru
 * @property string|null $no_rekening_tab
 * @property float|null $nilai_njop_agunan
 * @property string|null $kolek_reschedulling
 * @property float|null $persen_penjamin
 * @property int|null $ft_jt_temp
 * @property string|null $norek_deposito
 * @property float|null $dep_yg_dijaminkan
 * @property float|null $accru_yad_temp
 * @property float|null $nomin_yad_temp
 * @property float|null $bunga_yad_temp
 * @property float|null $saldo_bunga_yad
 * @property float|null $saldo_jam_kredit
 * @property string|null $rek_tab_premi
 * @property string|null $rek_tab_notariel
 * @property string|null $no_spk
 * @property float|null $potongan_bayar_pokok
 * @property float|null $potongan_bayar_bunga
 * @property string|null $potongan_tgl_tagihan
 * @property string|null $identitas_penjamin
 * @property string|null $npwp_penjamin
 * @property string|null $jenis_fasilitas
 * @property string|null $sifat
 * @property string|null $gol_kredit
 * @property string|null $jen_penggunaan
 * @property string|null $sektor_ekonomi
 * @property float|null $potongan1
 * @property float|null $potongan2
 * @property float|null $potongan3
 * @property string|null $rek_tab_potongan1
 * @property string|null $rek_tab_potongan2
 * @property string|null $rek_tab_potongan3
 * @property string|null $kolek_override
 * @property float|null $anggaran_pyad
 * @property float|null $pengembalian_pyad
 * @property float|null $migrasi_saldo_akhir_debius
 * @property float|null $saldo_akhir_denda
 * @property string|null $norek_tabungan_dijamin
 * @property float|null $saldo_akhir_debius
 * @property int|null $reschedulling_temp1
 * @property int|null $reschedulling_temp
 * @property float|null $plafond
 * @property float|null $tunggakan_pokok_angs_kolektif
 * @property float|null $tunggakan_bunga_angs_kolektif
 * @property int|null $baris_kartu
 * @property string|null $norek_potongan_pelunasan
 * @property float|null $potongan_pelunasan_pokok
 * @property float|null $potongan_pelunasan_bunga
 * @property float|null $angs_pokok
 * @property float|null $angs_bunga
 * @property float|null $angs_adm
 * @property string|null $flag_sid
 * @property string|null $norek_potongan_pelunasan1
 * @property float|null $potongan_pelunasan_pokok1
 * @property float|null $potongan_pelunasan_bunga1
 * @property string|null $tujuan_usaha
 * @property string|null $alamat_usaha
 * @property float|null $payment
 */
class Kredit extends LegacyModel
{
    use LogsActivity;

    protected $table = 'kredit';

    protected $primaryKey = 'no_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('kredit')
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Pembiayaan dibuat',
                'updated' => 'Pembiayaan diperbarui',
                'deleted' => 'Pembiayaan dihapus',
                default => $eventName,
            });
    }

    /** @return BelongsTo<Nasabah, $this> */
    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id', 'nasabah_id');
    }

    /** @return HasMany<Kretrans, $this> */
    public function trans(): HasMany
    {
        return $this->hasMany(Kretrans::class, 'no_rekening', 'no_rekening');
    }
}
