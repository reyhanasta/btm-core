<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tabung extends LegacyModel
{
    protected $table = 'tabung';

    protected $primaryKey = 'no_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id', 'nasabah_id');
    }

    public function trans(): HasMany
    {
        return $this->hasMany(Tabtrans::class, 'no_rekening', 'no_rekening');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(TabProduk::class, 'kode_produk', 'kode_produk');
    }

    protected function casts(): array
    {
        return ['keterangan' => LegacyTextCast::class];
    }
}
