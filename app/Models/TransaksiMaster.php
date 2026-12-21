<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiMaster extends LegacyModel
{
    protected $table = 'transaksi_master';

    protected $primaryKey = 'trans_id';

    public $incrementing = false;

    public function detail(): HasMany
    {
        return $this->hasMany(TransaksiDetail::class, 'master_id', 'trans_id');
    }

    protected function casts(): array
    {
        return ['uraian' => LegacyTextCast::class];
    }
}
