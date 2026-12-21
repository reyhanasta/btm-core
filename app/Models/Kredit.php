<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kredit extends LegacyModel
{
    protected $table = 'kredit';

    protected $primaryKey = 'no_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id', 'nasabah_id');
    }

    public function trans(): HasMany
    {
        return $this->hasMany(Kretrans::class, 'no_rekening', 'no_rekening');
    }
}
