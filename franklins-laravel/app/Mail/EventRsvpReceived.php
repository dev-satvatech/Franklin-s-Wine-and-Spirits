<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use Illuminate\Mail\Mailables\Address;

/** A new booking, or one its guest cancelled, sent to the store. Replying to it writes to the guest. */
class EventRsvpReceived extends EventBookingMail
{
    public function template(): EmailTemplate
    {
        return $this->rsvp->isConfirmed() ? EmailTemplate::StoreNewBooking : EmailTemplate::StoreBookingCancelled;
    }

    protected function answerTo(): Address
    {
        return new Address($this->rsvp->store_event_rsvp_email, $this->rsvp->store_event_rsvp_name);
    }

    protected function rows(): array
    {
        $event = $this->rsvp->event;
        $places = $event->store_event_capacity;

        return [
            'Event' => $event->store_event_title,
            'Date' => $event->dateLabel().', '.$event->timeLabel(),
            'Name' => $this->rsvp->store_event_rsvp_name,
            'Email' => $this->rsvp->store_event_rsvp_email,
            'Phone' => $this->rsvp->store_event_rsvp_phone,
            'Guests' => (string) $this->rsvp->store_event_rsvp_guests,
            'Booked now' => $event->bookedGuests().($places === null ? '' : ' of '.$places),
        ];
    }
}
