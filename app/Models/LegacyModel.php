<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Dasar semua model tabel legacy (koneksi "legacy", MyISAM, tanpa timestamps).
 * - JANGAN pakai date-cast Carbon di model turunan (ada zero-date 0000-00-00).
 * - Nama atribut lowercase (koneksi legacy memakai PDO::ATTR_CASE => CASE_LOWER).
 * - PK string: set $incrementing=false, $keyType='string' di model turunan.
 */
abstract class LegacyModel extends Model
{
    protected $connection = 'legacy';

    public $timestamps = false;

    protected $guarded = [];
}
