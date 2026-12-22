<?php

namespace App\Mail;

use App\Models\EventEnquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** New event enquiry, sent to the store. Replying to it writes to the customer. */
class EventEnquiryReceived extends Mailable
{
    public function __construct(public EventEnquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $e = $this->enquiry;

        return new Envelope(
            replyTo: [new Address($e->event_enquiry_email, $e->event_enquiry_first_name.' '.$e->event_enquiry_last_name)],
            subject: 'New event enquiry: '.$e->event_enquiry_type.', '.$e->event_enquiry_date->format('M j, Y'),
        );
    }

    public function content(): Content
    {
        $e = $this->enquiry;

        return new Content(
            view: 'emails.events.enquiry',
            with: ['rows' => array_filter([
                'Name' => $e->event_enquiry_first_name.' '.$e->event_enquiry_last_name,
                'Email' => $e->event_enquiry_email,
                'Phone' => $e->event_enquiry_phone,
                'Best way to reach them' => $e->event_enquiry_contact_by,
                'Type of event' => $e->event_enquiry_type,
                'Event date' => $e->event_enquiry_date->format('l, F j, Y'),
                'Guests' => number_format($e->event_enquiry_guests),
                'Length' => $e->event_enquiry_hours,
                'Venue or town' => $e->event_enquiry_venue,
                'Drinks' => implode(', ', $e->event_enquiry_drinks ?? []),
                'Budget' => $e->event_enquiry_budget,
                'Pickup or delivery' => $e->event_enquiry_fulfilment,
            ], fn ($value) => $value !== null && $value !== '')],
        );
    }
}
