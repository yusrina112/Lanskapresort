<?php

namespace App\Support;

final class Money
{
    public static function rupiah(int|float $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp '.number_format(abs($amount), 0, ',', '.');
    }
}
