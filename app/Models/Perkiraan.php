<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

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
