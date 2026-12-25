<?php

namespace App\Mail;

use App\Models\StoreEventRsvp;
use App\Services\Events\EventRsvps;
use App\Services\Events\EventSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** The event's details for a guest, with a link to cancel while that is possible. EventRsvpUpdated is the same with other words. */
class EventRsvpConfirmed extends Mailable
{
    public function __construct(public StoreEventRsvp $rsvp) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You’re on the list: '.$this->rsvp->event->store_event_title);
    }

    public function content(): Content
    {
        return $this->message('You’re on the list', 'Thanks, '.$this->rsvp->store_event_rsvp_name.'. Your booking is confirmed. We look forward to seeing you.');
    }

    protected function message(string $title, string $words): Content
    {
        $event = $this->rsvp->event;

        return new Content(view: 'emails.events.rsvp', with: [
            'title' => $title,
            'words' => $words,
            'cancelled' => $event->isCancelled(),
            'rows' => array_filter([
                'Event' => $event->store_event_title,
                'Date' => $event->dateLabel(),
                'Time' => $event->timeLabel(),
                'Where' => $event->place(),
                'Guests' => (string) $this->rsvp->store_event_rsvp_guests,
                'Price' => $event->priceLabel().($event->store_event_price > 0 ? ', paid at the store' : ''),
            ]),
            'eventUrl' => route('events.show', $event->store_event_slug),
            'cancelUrl' => $this->canCancel() ? URL::signedRoute('events.rsvp.cancel', ['rsvp' => $this->rsvp->getKey()]) : null,
            'cancelUntil' => app(EventSettings::class)->cancelUntil($event)?->format('D, M j, g:i A'),
        ]);
    }

    protected function canCancel(): bool
    {
        return app(EventRsvps::class)->guestCanCancel($this->rsvp->event);
    }
}
