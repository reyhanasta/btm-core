<?php

namespace App\Support;

/**
 * Helper teks untuk kolom legacy (latin1/CP1252, char(n)).
 * - toLatin: UTF-8 (dari PHP/React) → byte Windows-1252 yang dipahami koneksi legacy.
 * - fromLatin: byte Windows-1252 dari DB → UTF-8 (untuk hasil query builder mentah).
 * - cut: potong sesuai panjang kolom char(n) (dihitung setelah konversi latin).
 */
class LegacyText
{
    public static function toLatin(?string $value): string
    {
        return mb_convert_encoding((string) $value, 'Windows-1252', 'UTF-8');
    }

    public static function fromLatin(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (mb_check_encoding($value, 'UTF-8') && ! mb_check_encoding($value, 'Windows-1252')) {
            return $value;
        }

        return mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    public static function cut(?string $value, int $length): string
    {
        return mb_substr(self::toLatin($value), 0, $length, 'Windows-1252');
    }
}
