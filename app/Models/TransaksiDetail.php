<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel legacy `transaksi_detail` (koneksi legacy, tanpa timestamps).
 * Daftar kolom mengikuti skema database/schema/rengat-test.sql.
 *
 * @property int $trans_id
 * @property int|null $master_id
 * @property string|null $kode_perk
 * @property float|null $debet
 * @property float|null $kredit
 */
class TransaksiDetail extends LegacyModel
{
    protected $table = 'transaksi_detail';

    protected $primaryKey = 'trans_id';

    public $incrementing = false;

    /** @return BelongsTo<TransaksiMaster, $this> */
    public function master(): BelongsTo
    {
        return $this->belongsTo(TransaksiMaster::class, 'master_id', 'trans_id');
    }
}
