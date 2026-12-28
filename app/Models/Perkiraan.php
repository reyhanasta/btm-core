<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

/**
 * Tabel legacy `perkiraan` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property string $kode_perk
 * @property string|null $nama_perk
 * @property string|null $kode_induk
 * @property int|null $level_perk
 * @property string|null $g_or_d
 * @property float|null $saldo_awal
 * @property float|null $saldo_debet
 * @property float|null $saldo_kredit
 * @property float|null $saldo_akhir
 * @property string|null $is_bank
 * @property string|null $d_or_k
 * @property string|null $just_a_trigger
 * @property string|null $type_perk
 * @property float|null $saldo_awal_temp
 * @property float|null $saldo_debet_temp
 * @property float|null $saldo_kredit_temp
 * @property float|null $saldo_akhir_temp
 * @property string|null $tanggal_temp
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
 * @property string|null $tanggal_temp1
 * @property string|null $tanggal_temp2
 * @property float|null $rencana
 * @property string|null $kode_alternatif
 * @property string|null $kode_konsolidasi
 * @property float|null $saldo_awal1
 * @property float|null $saldo_awal2
 * @property float|null $saldo_awal3
 * @property float|null $saldo_awal4
 * @property float|null $saldo_awal5
 * @property float|null $saldo_awal6
 * @property float|null $saldo_awal7
 * @property float|null $saldo_awal8
 * @property float|null $saldo_awal9
 * @property float|null $saldo_awal10
 * @property float|null $saldo_awal11
 * @property float|null $saldo_awal12
 * @property float|null $saldo_001
 * @property float|null $saldo_002
 * @property float|null $saldo_003
 * @property float|null $saldo_004
 * @property float|null $saldo_005
 * @property float|null $saldo_006
 * @property float|null $saldo_007
 * @property float|null $saldo_008
 * @property float|null $saldo_009
 * @property float|null $saldo_010
 * @property float|null $saldo_011
 * @property float|null $saldo_012
 * @property float|null $saldo_013
 * @property float|null $saldo_kons
 * @property int $id_perk
 * @property int $id_induk
 * @property float|null $rencana_01
 * @property float|null $rencana_02
 * @property float|null $rencana_03
 * @property float|null $rencana_04
 * @property float|null $rencana_05
 * @property float|null $rencana_06
 * @property float|null $rencana_07
 * @property float|null $rencana_08
 * @property float|null $rencana_09
 * @property float|null $rencana_10
 * @property float|null $rencana_11
 * @property float|null $rencana_12
 * @property float|null $realisasi_bulanan
 * @property float|null $saldo_tahun_lalu
 * @property string|null $kode_kantor_perk
 * @property int|null $tahun
 * @property string|null $sandi_bi
 * @property float|null $my150111111845
 */
class Perkiraan extends LegacyModel
{
    protected $table = 'perkiraan';

    protected $primaryKey = 'kode_perk';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['nama_perk' => LegacyTextCast::class];
    }
}
