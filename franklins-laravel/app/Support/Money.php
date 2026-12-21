<?php

namespace App\Support;

/**
 * Money as whole cents, so totals never pick up floating-point errors ($0.10 + $0.20 is exactly 30 cents).
 */
final class Money
{
    /** "12.34", 12.34 or 12 => 1234 cents. */
    public static function toCents(float|int|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** 1234 => "12.34" (for decimal columns). */
    public static function toDecimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** 1234 => "$12.34". */
    public static function format(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
