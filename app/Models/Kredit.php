<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Kredit extends LegacyModel
{
    use LogsActivity;

    protected $table = 'kredit';

    protected $primaryKey = 'no_rekening';

    public $incrementing = false;

    protected $keyType = 'string';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('kredit')
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Pembiayaan dibuat',
                'updated' => 'Pembiayaan diperbarui',
                'deleted' => 'Pembiayaan dihapus',
                default => $eventName,
            });
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class, 'nasabah_id', 'nasabah_id');
    }

    public function trans(): HasMany
    {
        return $this->hasMany(Kretrans::class, 'no_rekening', 'no_rekening');
    }
}
