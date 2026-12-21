<?php

namespace App\Exceptions;

class RekeningTutupException extends BtmException
{
    public static function make(string $noRekening, string $jenis = 'tabungan'): self
    {
        return new self("Rekening {$jenis} {$noRekening} tidak aktif / sudah ditutup.");
    }
}
