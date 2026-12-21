<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tabtrans extends LegacyModel
{
    protected $table = 'tabtrans';

    protected $primaryKey = 'tabtrans_id';

    public $incrementing = false;

    public function tabung(): BelongsTo
    {
        return $this->belongsTo(Tabung::class, 'no_rekening', 'no_rekening');
    }

    protected function casts(): array
    {
        return ['keterangan' => LegacyTextCast::class];
    }
}
