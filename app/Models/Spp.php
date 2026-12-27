<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Spp extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'nama_pihak_1',
        'nama_pihak_2',
        'nama_pihak_3',
        'nama_pihak_4',
        'alamat_pihak_1',
        'ktp_pihak_1',
        'jaminan',
        'usaha',
        'product',
        'no_akad',
        'payment_type',
        'tanggal_pencairan',
        'plafon',
        'biaya_profisi',
        'biaya_adm',
        'biaya_materai',
        'fee_materai',
        'pendapatan_murabaah',
        'pembiayaan_murabaah',
        'user_id',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('spp')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'SPP dibuat',
                'updated' => 'SPP diperbarui',
                'deleted' => 'SPP dihapus',
                default => $eventName,
            });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_pencairan' => 'date:Y-m-d',
            'plafon' => 'decimal:2',
            'biaya_profisi' => 'decimal:2',
            'biaya_adm' => 'decimal:2',
            'biaya_materai' => 'decimal:2',
            'fee_materai' => 'decimal:2',
            'pendapatan_murabaah' => 'decimal:2',
            'pembiayaan_murabaah' => 'decimal:2',
        ];
    }
}
