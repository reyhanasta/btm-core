<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiDetail extends LegacyModel
{
    protected $table = 'transaksi_detail';

    protected $primaryKey = 'trans_id';

    public $incrementing = false;

    public function master(): BelongsTo
    {
        return $this->belongsTo(TransaksiMaster::class, 'master_id', 'trans_id');
    }
}
