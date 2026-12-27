<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

class KreProduk extends LegacyModel
{
    protected $table = 'kre_produk';

    protected $primaryKey = 'kode_produk';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_produk' => LegacyTextCast::class];
    }
}
