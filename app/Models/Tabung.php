<?php

namespace App\Models;

use App\Casts\LegacyTextCast;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Tabung extends LegacyModel
{
    use LogsActivity;

    protected $table = 'tabung';

    protected $primaryKey = 'no_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tabungan')
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Rekening tabungan dibuat',
                'updated' => 'Rekening tabungan diperbarui',
                'deleted' => 'Rekening tabungan dihapus',
                default => $eventName,
            });
    }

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
