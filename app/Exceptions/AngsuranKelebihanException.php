<?php

namespace App\Exceptions;

class AngsuranKelebihanException extends BtmException
{
    public static function make(float $pokok, float $saldo): self
    {
        return new self(sprintf(
            'Porsi pokok angsuran %.2f melebihi sisa pokok pinjaman %.2f.',
            $pokok,
            $saldo,
        ));
    }
}
