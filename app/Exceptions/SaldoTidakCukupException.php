<?php

namespace App\Exceptions;

class SaldoTidakCukupException extends BtmException
{
    public static function make(float $saldo, float $nominal, float $minimum): self
    {
        return new self(sprintf(
            'Saldo tidak cukup: saldo %.2f, penarikan %.2f, saldo minimum %.2f.',
            $saldo,
            $nominal,
            $minimum,
        ));
    }
}
