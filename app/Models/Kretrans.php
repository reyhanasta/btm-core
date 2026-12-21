<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kretrans extends LegacyModel
{
    protected $table = 'kretrans';

    protected $primaryKey = 'kretrans_id';

    public $incrementing = false;

    public function kredit(): BelongsTo
    {
        return $this->belongsTo(Kredit::class, 'no_rekening', 'no_rekening');
    }

    protected function casts(): array
    {
        return ['keterangan' => LegacyTextCast::class];
    }
}
