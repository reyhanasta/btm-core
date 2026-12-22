<?php

namespace App\Support;

/** Angka → terbilang Bahasa Indonesia (mis. 50000 → "lima puluh ribu rupiah"). */
class Terbilang
{
    private const ANGKA = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    /** Angka → terbilang tanpa satuan (mis. 21 → "dua puluh satu"). */
    public static function words(float $nilai): string
    {
        return trim(preg_replace('/\s+/', ' ', self::ucap((int) floor(abs($nilai)))));
    }

    public static function make(float $nilai): string
    {
        return self::words($nilai).' rupiah';
    }

    private static function ucap(int $n): string
    {
        if ($n < 12) {
            return self::ANGKA[$n];
        }
        if ($n < 20) {
            return self::ucap($n - 10).' belas';
        }
        if ($n < 100) {
            return self::ucap(intdiv($n, 10)).' puluh '.self::ucap($n % 10);
        }
        if ($n < 200) {
            return 'seratus '.self::ucap($n - 100);
        }
        if ($n < 1000) {
            return self::ucap(intdiv($n, 100)).' ratus '.self::ucap($n % 100);
        }
        if ($n < 2000) {
            return 'seribu '.self::ucap($n - 1000);
        }
        if ($n < 1_000_000) {
            return self::ucap(intdiv($n, 1000)).' ribu '.self::ucap($n % 1000);
        }
        if ($n < 1_000_000_000) {
            return self::ucap(intdiv($n, 1_000_000)).' juta '.self::ucap($n % 1_000_000);
        }
        if ($n < 1_000_000_000_000) {
            return self::ucap(intdiv($n, 1_000_000_000)).' miliar '.self::ucap($n % 1_000_000_000);
        }

        return self::ucap(intdiv($n, 1_000_000_000_000)).' triliun '.self::ucap($n % 1_000_000_000_000);
    }
}
