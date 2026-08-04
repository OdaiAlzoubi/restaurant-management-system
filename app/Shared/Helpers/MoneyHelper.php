<?php

namespace App\Shared\Helpers;

class MoneyHelper
{
    public static function formatMoney(float $amount, string $currency = 'USD'): string
    {
        return number_format($amount, 2).' '.$currency;
    }

    public static function roundMoney(float $amount): float
    {
        return round($amount, 2);
    }

    public static function formatCents(int $cents, string $currency = 'USD'): string
    {
        return self::formatMoney($cents / 100, $currency);
    }
}
