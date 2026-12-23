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
            replyTo: [new Address($e->event_enquiry_email, $e->customerName())],
            subject: 'New event enquiry: '.$e->event_enquiry_type.', '.$e->event_enquiry_date->format('M j, Y'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.events.enquiry', with: ['rows' => $this->enquiry->details()]);
    }
}
