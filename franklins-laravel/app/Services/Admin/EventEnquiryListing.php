<?php

namespace App\Services\Admin;

use App\Models\Contracts\Inquiry;
use App\Models\EventEnquiry;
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

    protected function query(): Builder
    {
        return EventEnquiry::query();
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
