<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Setting aplikasi baru (DB btm_core, bukan legacy).
 *
 * @property string $name
 * @property string|null $value
 */
class BtmSetting extends Model
{
    protected $table = 'btm_settings';

    public $timestamps = false;

    protected $fillable = ['name', 'value'];

    public static function get(string $name, ?string $default = null): ?string
    {
        $value = static::query()->where('name', $name)->value('value');

        return $value ?? $default;
    }

    public static function put(string $name, ?string $value): void
    {
        static::query()->updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
