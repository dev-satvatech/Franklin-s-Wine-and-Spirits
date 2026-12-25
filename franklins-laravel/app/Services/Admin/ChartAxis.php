<?php

namespace App\Services\Admin;

/** The top of a chart's axis: a round figure that divides into four. */
final class ChartAxis
{
    /** The first round amount (in cents) at or above the highest bar, at least $100. */
    public static function money(int $cents): int
    {
        for ($unit = 10000; ; $unit *= 10) {
            foreach ([1, 2, 4, 6, 8] as $step) {
                if ($unit * $step >= $cents) {
                    return $unit * $step;
                }
            }
        }
    }

    /** The same for a number of orders, at least 4. */
    public static function count(int $count): int
    {
        for ($unit = 4; ; $unit *= 10) {
            foreach ([1, 2, 3, 5] as $step) {
                if ($unit * $step >= $count) {
                    return $unit * $step;
                }
            }
        }
    }

    /** @return list<string> the five labels, top to bottom */
    public static function labels(int $top, bool $money): array
    {
        return array_map(fn (int $quarter) => $money ? self::dollars($top * $quarter / 4) : number_format($top * $quarter / 4), [4, 3, 2, 1, 0]);
    }

    private static function dollars(int|float $cents): string
    {
        $dollars = $cents / 100;

        return $dollars >= 1000 ? '$'.($dollars / 1000).'k' : '$'.$dollars;
    }
}
