<?php

namespace App\Mail;

use App\Models\StoreEventRsvp;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** For the store: a new RSVP, or one its guest cancelled. Replying to it writes to the guest. */
class EventRsvpReceived extends Mailable
{
    public function __construct(public StoreEventRsvp $rsvp) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->rsvp->store_event_rsvp_email, $this->rsvp->store_event_rsvp_name)],
            subject: ($this->rsvp->isConfirmed() ? 'New booking: ' : 'Booking cancelled: ').$this->rsvp->event->store_event_title.', '.$this->rsvp->event->dateLabel(),
        );
    }

    public function content(): Content
    {
        $event = $this->rsvp->event;
        $places = $event->store_event_capacity;

        return new Content(view: 'emails.events.rsvp-received', with: [
            'title' => $this->rsvp->isConfirmed() ? 'New booking' : 'Booking cancelled',
            'rows' => [
                'Event' => $event->store_event_title,
                'Date' => $event->dateLabel().', '.$event->timeLabel(),
                'Name' => $this->rsvp->store_event_rsvp_name,
                'Email' => $this->rsvp->store_event_rsvp_email,
                'Phone' => $this->rsvp->store_event_rsvp_phone,
                'Guests' => (string) $this->rsvp->store_event_rsvp_guests,
                'Booked now' => $event->bookedGuests().($places === null ? '' : ' of '.$places),
            ],
            'url' => route('admin.events.show', $event),
        ]);
    }
}
