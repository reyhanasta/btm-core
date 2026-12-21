<?php

namespace App\Exceptions;

class UnbalancedJournalException extends BtmException
{
    public static function make(float $debet, float $kredit): self
    {
        return new self(sprintf(
            'Jurnal tidak seimbang: total debet %.2f ≠ total kredit %.2f.',
            $debet,
            $kredit,
        ));
    }
}
