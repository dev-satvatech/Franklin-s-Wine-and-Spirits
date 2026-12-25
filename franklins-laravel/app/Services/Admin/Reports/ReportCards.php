<?php

namespace App\Services\Admin\Reports;

use App\Support\Money;

/** The figure cards at the top of a report, with the change from the period before. */
final class ReportCards
{
    public static function money(string $label, int $cents, ?int $previous, string $note): array
    {
        return self::card($label, Money::format($cents), $cents, $previous, $note);
    }

    public static function count(string $label, int $count, ?int $previous, string $note): array
    {
        return self::card($label, number_format($count), $count, $previous, $note);
    }

    /**
     * @param  int|float|null  $previous  null or 0: there is nothing to compare with
     * @param  bool|null  $upIsGood  null: neither is, such as for a discount
     * @return array{label: string, value: string, delta: string|null, good: bool|null, note: string}
     */
    public static function card(string $label, string $value, int|float|null $current, int|float|null $previous, string $note, ?bool $upIsGood = true): array
    {
        $change = $previous > 0 && $current !== null ? round(($current - $previous) / $previous * 100, 1) : null;

        return [
            'label' => $label,
            'value' => $value,
            'delta' => $change === null ? null : ($change < 0 ? '−' : '+').number_format(abs($change), 1).'%',
            'good' => $change === null || $upIsGood === null || $change == 0 ? null : ($change > 0) === $upIsGood,
            'note' => $note,
        ];
    }
}
