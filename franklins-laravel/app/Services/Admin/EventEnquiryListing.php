<?php

namespace App\Services\Admin;

use App\Models\Contracts\Inquiry;
use App\Models\EventEnquiry;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Weddings & Parties inquiries as rows ready to show. */
class EventEnquiryListing extends InquiryListing
{
    public function statuses(): array
    {
        return EventEnquiry::STATUSES;
    }

    public function filters(): array
    {
        return [
            'type' => ['label' => 'Type of event', 'all' => 'All event types', 'column' => 'event_enquiry_type', 'options' => EventEnquiry::TYPES],
            'fulfilment' => ['label' => 'Pickup or delivery', 'all' => 'Pickup or delivery', 'column' => 'event_enquiry_fulfilment', 'options' => EventEnquiry::FULFILMENT],
        ];
    }

    public function eventDates(): array
    {
        return [
            '' => 'Any event date', 'today' => 'Event today', '7d' => 'Event in the next 7 days', '30d' => 'Event in the next 30 days',
            'upcoming' => 'All upcoming events', 'past' => 'Past events', 'custom' => 'Custom event dates…',
        ];
    }

    public function sorts(): array
    {
        return ['' => 'Sort: Newest first', 'event_asc' => 'Sort: Event date ascending', 'event_desc' => 'Sort: Event date descending'];
    }

    /** The event date is a day without a time zone, so it is compared with the store's days as they are. */
    protected function narrow(Builder $query, InquiryFilters $filters): Builder
    {
        $today = CarbonImmutable::now(StoreSettings::timezone())->startOfDay();
        [$first, $until] = match ($filters->event) {
            'today' => [$today, $today->addDay()],
            '7d' => [$today, $today->addDays(7)],
            '30d' => [$today, $today->addDays(30)],
            'upcoming' => [$today, null],
            'past' => [null, $today],
            'custom' => [
                $filters->eventFrom !== '' ? CarbonImmutable::parse($filters->eventFrom) : null,
                $filters->eventTo !== '' ? CarbonImmutable::parse($filters->eventTo)->addDay() : null,
            ],
            default => [null, null],
        };

        return $query
            ->when($first, fn (Builder $q) => $q->where('event_enquiry_date', '>=', $first->toDateString()))
            ->when($until, fn (Builder $q) => $q->where('event_enquiry_date', '<', $until->toDateString()));
    }

    /** Events on the same day: the newest inquiry first. */
    protected function order(Builder $query, InquiryFilters $filters): Builder
    {
        return parent::order($query->when($filters->sort !== '', fn (Builder $q) => $q->orderBy('event_enquiry_date', $filters->sort === 'event_asc' ? 'asc' : 'desc')), $filters);
    }

    protected function query(): Builder
    {
        return EventEnquiry::query();
    }

    protected function indexRoute(): string
    {
        return 'admin.event-inquiries.index';
    }

    public function module(): string
    {
        return 'event-inquiries';
    }

    public function noun(): string
    {
        return 'inquiry';
    }

    protected function prefix(): string
    {
        return 'event_enquiry';
    }

    protected function searchColumns(): array
    {
        return ['event_enquiry_first_name', 'event_enquiry_last_name', 'event_enquiry_email', 'event_enquiry_phone', 'event_enquiry_venue'];
    }

    /** @param  EventEnquiry  $inquiry */
    protected function row(Inquiry $inquiry): array
    {
        return [
            'url' => route('admin.event-inquiries.show', $inquiry),
            'type' => $inquiry->event_enquiry_type,
            'eventDate' => $inquiry->event_enquiry_date->format('M j, Y'),
            'guests' => number_format($inquiry->event_enquiry_guests),
            'fulfilment' => $inquiry->event_enquiry_fulfilment,
        ];
    }
}
