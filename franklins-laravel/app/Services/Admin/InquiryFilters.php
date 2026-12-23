<?php

namespace App\Services\Admin;

use App\Enums\InquiryStatus;
use Carbon\CarbonImmutable;

/**
 * The query string of the two inquiry lists (?q=&status=&date=&from=&to=&event=&event_from=&event_to=&sort= and the list's own
 * choices), cleaned up. An unknown choice shows everything. The ones about the event are for lists that have one.
 */
final class InquiryFilters
{
    /** @param  array<string, string>  $choices  the chosen value of each of the list's own filters, '' for all */
    private function __construct(
        public readonly string $search,
        public readonly ?InquiryStatus $status,
        public readonly array $choices,
        public readonly string $date,
        public readonly string $from,
        public readonly string $to,
        public readonly string $event,
        public readonly string $eventFrom,
        public readonly string $eventTo,
        public readonly string $sort,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query, InquiryListing $listing): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $choices = [];
        foreach ($listing->filters() as $name => $filter) {
            $choices[$name] = in_array($text($name), $filter['options'], true) ? $text($name) : '';
        }
        $status = InquiryStatus::tryFrom($text('status'));

        return new self(
            search: mb_substr($text('q'), 0, 100),
            status: in_array($status, $listing->statuses(), true) ? $status : null,
            choices: $choices,
            date: array_key_exists($text('date'), DateChoice::CHOICES) ? $text('date') : '',
            from: DateChoice::clean($text('from')),
            to: DateChoice::clean($text('to')),
            event: array_key_exists($text('event'), $listing->eventDates()) ? $text('event') : '',
            eventFrom: DateChoice::clean($text('event_from')),
            eventTo: DateChoice::clean($text('event_to')),
            sort: array_key_exists($text('sort'), $listing->sorts()) ? $text('sort') : '',
        );
    }

    /** @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null} */
    public function period(): array
    {
        return DateChoice::period($this->date, $this->from, $this->to);
    }
}
