<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Teks tabel legacy tersimpan di kolom latin1 berisi byte Windows-1252.
 * Cast ini mengonversi ke UTF-8 saat dibaca (agar React bisa menampilkannya)
 * dan sebaliknya saat ditulis, sehingga koneksi charset=latin1 tidak merusak
 * data CP1252 (mis. tanda kutip tipografis, huruf beraksen).
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class LegacyTextCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return $value === '' ? '' : null;
        }

        if (! is_string($value)) {
            return null;
        }

        if (mb_check_encoding($value, 'UTF-8') && ! mb_check_encoding($value, 'Windows-1252')) {
            // Sebagian kecil data dev sudah UTF-8 (hasil edit manual); biarkan.
            return $value;
        }

        return mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return $value === '' ? '' : null;
        }

        return mb_convert_encoding((string) $value, 'Windows-1252', 'UTF-8');
    }
}
