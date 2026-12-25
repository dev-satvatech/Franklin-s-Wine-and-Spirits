<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** For guests, when the event's time or place changed, or it was cancelled. */
class EventRsvpUpdated extends EventRsvpConfirmed
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->rsvp->event->isCancelled() ? 'Cancelled: ' : 'Changed: ').$this->rsvp->event->store_event_title);
    }

    public function content(): Content
    {
        $name = $this->rsvp->store_event_rsvp_name;

        return $this->rsvp->event->isCancelled()
            ? $this->message('This event is cancelled', "Hi {$name}, we’re sorry: this event will not take place. You don’t need to do anything.")
            : $this->message('An event you’re coming to has changed', "Hi {$name}, please check the details below. Your booking still counts.".($this->canCancel() ? ' If you can’t make it, you can cancel it.' : ''));
    }
}
