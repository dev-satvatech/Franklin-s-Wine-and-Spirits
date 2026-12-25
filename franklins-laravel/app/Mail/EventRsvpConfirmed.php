<?php

namespace App\Mail;

use App\Enums\EmailTemplate;

/** The event's details for a guest, with a link to cancel while that is possible. EventRsvpUpdated is the same with other words. */
class EventRsvpConfirmed extends EventBookingMail
{
    public function template(): EmailTemplate
    {
        return EmailTemplate::BookingConfirmed;
    }

    protected function rows(): array
    {
        $event = $this->rsvp->event;

        return array_filter([
            'Event' => $event->store_event_title,
            'Date' => $event->dateLabel(),
            'Time' => $event->timeLabel(),
            'Where' => $event->place(),
            'Guests' => (string) $this->rsvp->store_event_rsvp_guests,
            'Price' => $event->priceLabel().($event->store_event_price > 0 ? ', paid at the store' : ''),
        ]);
    }
}
