<?php

namespace Sibeffect\SpencerTaxi\Support;

use Illuminate\Support\Number;

class Money
{
    /**
     * Formatting only: the amount is already calculated and rounded.
     */
    public static function format(string $amount): string
    {
        return (string) Number::currency((float) $amount, 'EUR', 'fr');
    }
}
