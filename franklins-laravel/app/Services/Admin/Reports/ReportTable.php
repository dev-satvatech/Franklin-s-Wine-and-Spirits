<?php

namespace App\Services\Admin\Reports;

use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * A table of a report. Money is in cents; the page and the CSV file each write the values their own way.
 */
final class ReportTable
{
    /**
     * @param  array<string, array{label: string, type: 'text'|'count'|'money'|'percent', sort?: bool}>  $columns  key => column
     * @param  iterable<array<string, mixed>>  $rows  by column key. Also: "urls" (column key => link) and "iso" (the first column in the CSV file)
     * @param  array<string, int|float>|null  $totals  by column key
     */
    public function __construct(
        public readonly string $title,
        public readonly array $columns,
        public readonly iterable $rows,
        public readonly ?array $totals = null,
        public readonly string $empty = 'Nothing in this period.',
        /** The column the rows are sorted by, when they can be sorted. */
        public readonly string $sort = '',
        public readonly bool $ascending = false,
        public readonly string $note = '',
    ) {}

    public function pages(): ?LengthAwarePaginator
    {
        return $this->rows instanceof LengthAwarePaginator ? $this->rows : null;
    }

    public function isEmpty(): bool
    {
        return count($this->rows) === 0;
    }

    public function text(string $column, mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            $this->columns[$column]['type'] === 'money' => ($value < 0 ? '−' : '').Money::format(abs($value)),
            $this->columns[$column]['type'] === 'count' => number_format($value),
            $this->columns[$column]['type'] === 'percent' => rtrim(rtrim(number_format($value, 2), '0'), '.').'%',
            default => (string) $value,
        };
    }

    /** @return list<string> */
    public function csvHeadings(): array
    {
        return array_column($this->columns, 'label');
    }

    /** @return \Generator<int, list<string|int|float|null>> plain numbers, so a spreadsheet can add them up */
    public function csvRows(): \Generator
    {
        $line = fn (array $row) => array_map(fn (string $key) => match (true) {
            ($row[$key] ?? null) === null => null,
            $this->columns[$key]['type'] === 'money' => Money::toDecimal($row[$key]),
            default => $row[$key],
        }, array_keys($this->columns));

        foreach ($this->rows as $row) {
            yield $line(isset($row['iso']) ? [array_key_first($this->columns) => $row['iso']] + $row : $row);
        }
        if ($this->totals !== null) {
            yield $line([array_key_first($this->columns) => 'Total'] + $this->totals);
        }
    }
}
