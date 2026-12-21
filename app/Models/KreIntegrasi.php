<?php

namespace App\Models;

use App\Casts\LegacyTextCast;

class KreIntegrasi extends LegacyModel
{
    protected $table = 'kre_integrasi';

    protected $primaryKey = 'kode_integrasi';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['deskripsi_integrasi' => LegacyTextCast::class];
    }
}
