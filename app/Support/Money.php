<?php

namespace App\Support;

/**
 * Money formatting.
 *
 * The canonical internal unit is the Iranian Toman, stored as an integer
 * everywhere (never a float). Display switches between Persian and Latin
 * numerals on demand; machine-facing output always uses Latin digits.
 */
class Money
{
    public const CURRENCY = 'تومان';

    public const CURRENCY_LATIN = 'Toman';

    /** Toman amounts below this are shown with a unit suffix in full. */
    public const SPLIT_THRESHOLD = 10_000;

    /**
     * Format with Persian digits and a thousands separator.
     * e.g. 1250000 → «۱٬۲۵۰٬۰۰۰»
     */
    public static function format(int|float|string $amount): string
    {
        $amount = (int) $amount;

        $negative = $amount < 0;
        $grouped = number_format(abs($amount), 0, '.', '٬');

        return ($negative ? '-' : '').Persian::digits($grouped);
    }

    /** Latin digits with a thin-space separator, e.g. 1,250,000. */
    public static function formatLatin(int|float|string $amount): string
    {
        return number_format((int) $amount, 0, '.', ',');
    }

    /** «۱٬۲۵۰٬۰۰۰ تومان» */
    public static function withUnit(int|float|string $amount): string
    {
        return self::format($amount).' '.self::CURRENCY;
    }

    /**
     * Compact form for tight spaces: 1250000 → «۱٫۲۵ میلیون».
     * Falls back to the full amount below the threshold.
     */
    public static function compact(int|float|string $amount): string
    {
        $amount = (int) $amount;
        $abs = abs($amount);

        if ($abs < self::SPLIT_THRESHOLD) {
            return self::format($amount);
        }

        if ($abs >= 1_000_000_000) {
            $value = $amount / 1_000_000_000;

            return self::trimNumber($value).' میلیارد';
        }

        if ($abs >= 1_000_000) {
            $value = $amount / 1_000_000;

            return self::trimNumber($value).' میلیون';
        }

        if ($abs >= 10_000) {
            $value = $amount / 10_000;

            return self::trimNumber($value).' هزار';
        }

        return self::format($amount);
    }

    /** Round to at most 2 decimals and drop trailing zeros. */
    private static function trimNumber(float $value): string
    {
        $rounded = round($value, 2);
        $formatted = rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');

        return Persian::digits($formatted);
    }

    /**
     * Rial → Toman. Iranian gateways frequently quote Rial while the store
     * prices in Toman; converting explicitly keeps the boundary visible.
     */
    public static function rialToToman(int $rial): int
    {
        return (int) round($rial / 10);
    }

    public static function tomanToRial(int $toman): int
    {
        return $toman * 10;
    }
}
