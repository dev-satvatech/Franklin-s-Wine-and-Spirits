<?php

namespace App\Services\Admin\Catalog;

use App\Services\Admin\DateChoice;
use Carbon\CarbonImmutable;

/**
 * The query string of a catalog list (?q=&date=&from=&to=&sort= and the list's own filters), cleaned up. A value that is
 * not a choice counts as not chosen.
 */
final class CatalogFilters
{
    /** @param  array<string, string>  $values  the value of each of the list's own filters, '' for all */
    private function __construct(
        public readonly string $search,
        private readonly array $values,
        public readonly string $date,
        public readonly string $from,
        public readonly string $to,
        public readonly string $sort,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query, CatalogListing $listing): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';

        return new self(
            search: mb_substr($text('q'), 0, 100),
            values: array_combine(
                array_keys($listing->filters()),
                array_map(fn (string $name, CatalogFilter $filter) => $filter->clean($text($name)), array_keys($listing->filters()), $listing->filters()),
            ),
            date: array_key_exists($text('date'), $listing->dateChoices()) ? $text('date') : '',
            from: DateChoice::clean($text('from')),
            to: DateChoice::clean($text('to')),
            sort: array_key_exists($text('sort'), $listing->sorts()) ? $text('sort') : '',
        );
    }

    public function get(string $name): string
    {
        return $this->values[$name];
    }

    /** @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null} */
    public function period(): array
    {
        return DateChoice::period($this->date, $this->from, $this->to);
    }
}
