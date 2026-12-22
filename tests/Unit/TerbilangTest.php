<?php

namespace Tests\Unit;

use App\Support\Terbilang;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    public function test_words_dua_puluh_satu(): void
    {
        $this->assertSame('dua puluh satu', Terbilang::words(21));
    }

    public function test_words_tahun(): void
    {
        $this->assertSame('dua ribu dua puluh enam', Terbilang::words(2026));
    }

    public function test_make_tetap_rupiah(): void
    {
        $this->assertSame('lima puluh ribu rupiah', Terbilang::make(50000));
    }
}
