<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabel legacy `transaksi_master` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property int $trans_id
 * @property string|null $kode_jurnal
 * @property string|null $no_bukti
 * @property string|null $tgl_trans
 * @property string|null $uraian
 * @property string|null $modul_id_source
 * @property int|null $trans_id_source
 * @property int|null $userid
 * @property string|null $is_bank
 * @property string|null $kode_kantor
 */
class TransaksiMaster extends LegacyModel
{
    protected $table = 'transaksi_master';

    protected $primaryKey = 'trans_id';

    public $incrementing = false;

    /** @return HasMany<TransaksiDetail, $this> */
    public function detail(): HasMany
    {
        return $this->hasMany(TransaksiDetail::class, 'master_id', 'trans_id');
    }

    protected function casts(): array
    {
        return ['uraian' => LegacyTextCast::class];
    }
}
