<?php

namespace App\Services;

use Core\Config;

/**
 * Всички суми в системата са в евроцентове с включено ДДС.
 * Тук е единственото място, което знае как се показват.
 */
class Money
{
    public static function eur(int $cents): string
    {
        return number_format($cents / 100, 2, ',', ' ') . ' €';
    }

    public static function bgn(int $cents): string
    {
        $rate = (float) Config::shop('bgn_rate', 1.95583);
        return number_format($cents / 100 * $rate, 2, ',', ' ') . ' лв.';
    }

    /** „18,90 € (36,97 лв.)" — двойното показване през преходния период. */
    public static function full(int $cents): string
    {
        if (!Config::shop('show_bgn', true)) {
            return self::eur($cents);
        }
        return self::eur($cents) . ' <span class="bgn">(' . self::bgn($cents) . ')</span>';
    }

    /** ДДС-то, съдържащо се в брутна сума. */
    public static function vatOf(int $grossCents): int
    {
        if (!Config::shop('vat_enabled', true)) return 0;
        $rate = (float) Config::shop('vat_rate', 20);
        return (int) round($grossCents * $rate / (100 + $rate));
    }

    public static function netOf(int $grossCents): int
    {
        return $grossCents - self::vatOf($grossCents);
    }

    public static function vatRate(): float
    {
        return (float) Config::shop('vat_rate', 20);
    }

    public static function vatEnabled(): bool
    {
        return (bool) Config::shop('vat_enabled', true);
    }
}
