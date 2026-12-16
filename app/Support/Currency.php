<?php

namespace App\Support;

class Currency
{
    public static function format(float|int|string $amount): string
    {
        $numeric = (float) $amount;
        $prefix = $numeric < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($numeric), 0, ',', '.');
    }
}
