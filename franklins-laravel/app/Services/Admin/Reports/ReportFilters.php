<?php

namespace App\Services\Admin\Reports;

use App\Enums\ReportType;
use App\Services\Admin\OrderFilters;

/**
 * A report's query string (?period=&from=&to=&type=&group=&department=&brand=&sort=&dir=), cleaned up. A value that is not one of the
 * choices, or that this report doesn't use, falls back to the default.
 */
final class ReportFilters
{
    public const TYPES = OrderFilters::TYPES;

    public const GROUPS = ['' => 'By product size', 'department' => 'By department', 'category' => 'By category', 'brand' => 'By brand'];

    private function __construct(
        public readonly ReportType $report,
        public readonly ReportPeriod $period,
        /** "pickup", "delivery" or "" for both. */
        public readonly string $type,
        public readonly string $group,
        public readonly int $department,
        public readonly int $brand,
        /** The column to sort by; the report ignores one it doesn't have. */
        public readonly string $sort,
        public readonly bool $ascending,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(ReportType $report, array $query): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $choice = fn (string $key, array $choices, bool $used) => $used && array_key_exists($text($key), $choices) ? $text($key) : '';
        $id = fn (string $key) => $report === ReportType::Products && ctype_digit($text($key)) ? (int) $text($key) : 0;

        return new self(
            report: $report,
            period: ReportPeriod::make($text('period'), $text('from'), $text('to')),
            type: $choice('type', self::TYPES, $report->filtersByFulfilment()),
            group: $choice('group', self::GROUPS, $report === ReportType::Products),
            department: $id('department'),
            brand: $id('brand'),
            sort: mb_substr($text('sort'), 0, 30),
            ascending: $text('dir') === 'asc',
        );
    }

    /**
     * The query string of this report with some values changed; defaults are left out.
     *
     * @param  array<string, string|int>  $changes
     * @return array<string, string|int>
     */
    public function query(array $changes = []): array
    {
        return array_filter($changes + $this->periodQuery() + [
            'type' => $this->type,
            'group' => $this->group,
            'department' => $this->department,
            'brand' => $this->brand,
            'sort' => $this->sort,
            'dir' => $this->ascending ? 'asc' : '',
        ], fn ($value) => $value !== '' && $value !== 0);
    }

    /** What another report's tab keeps: the period, and pickup or delivery when it has that filter. @return array<string, string|int> */
    public function tabQuery(ReportType $report): array
    {
        return array_filter($this->periodQuery() + ['type' => $report->filtersByFulfilment() ? $this->type : ''], fn ($value) => $value !== '');
    }

    /** @return array<string, string> */
    private function periodQuery(): array
    {
        $custom = $this->period->choice === 'custom';

        return [
            'period' => $this->period->choice === array_key_first(ReportPeriod::CHOICES) ? '' : $this->period->choice,
            'from' => $custom ? $this->period->from : '',
            'to' => $custom ? $this->period->to : '',
        ];
    }
}
