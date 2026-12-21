<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

class TabProduk extends LegacyModel
{
    protected $table = 'tab_produk';

    protected $primaryKey = 'kode_produk';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_produk' => LegacyTextCast::class];
    }
}
