<?php

namespace App\Services\Admin\Reports;

use App\Services\Admin\ChartAxis;
use App\Support\Money;

/** The charts of the reports, as heights and widths in % for the Blade partials. */
final class ReportCharts
{
    /** More labels than this don't fit under a chart on a phone. */
    private const LABELS = 6;

    /**
     * Upright bars, with one or two values stacked.
     *
     * @param  list<string>  $series  the name of each value, bottom one first
     * @param  list<array{label: string, title: string, values: list<int>}>  $points
     */
    public static function columns(string $title, string $sub, array $series, array $points, bool $money = true): array
    {
        $highest = max([0, ...array_map(fn ($p) => array_sum($p['values']), $points)]);
        $top = $money ? ChartAxis::money($highest) : ChartAxis::count($highest);
        $text = fn (int $value) => $money ? Money::format($value) : number_format($value);
        $every = max(1, (int) ceil(count($points) / self::LABELS));

        return [
            'kind' => 'columns',
            'title' => $title,
            'sub' => $sub,
            'series' => $series,
            'empty' => $highest === 0,
            'axis' => ChartAxis::labels($top, $money),
            'points' => array_map(fn (array $p, int $i) => [
                'label' => $i % $every === 0 ? $p['label'] : '',
                'title' => $p['title'].' · '.$text(array_sum($p['values'])).(count($series) > 1
                    ? ' ('.implode(', ', array_map(fn ($name, $value) => mb_strtolower($name).' '.$text($value), $series, $p['values'])).')' : ''),
                'heights' => array_map(fn (int $value) => round($value / $top * 100, 2), $p['values']),
            ], $points, array_keys($points)),
        ];
    }

    /**
     * Lying bars, longest first, for names.
     *
     * @param  list<array{label: string, value: int}>  $rows
     */
    public static function bars(string $title, string $sub, array $rows): array
    {
        $highest = max([1, ...array_column($rows, 'value')]);

        return [
            'kind' => 'bars',
            'title' => $title,
            'sub' => $sub,
            'empty' => $rows === [],
            'rows' => array_map(fn (array $row) => ['label' => $row['label'], 'value' => Money::format($row['value']), 'width' => round(max(0, $row['value']) / $highest * 100, 2)], $rows),
        ];
    }
}
