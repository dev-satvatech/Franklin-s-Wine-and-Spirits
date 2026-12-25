<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Models\StoreEvent;

/** Tells a guest that the time or place changed, or that the event is cancelled. */
class EventRsvpUpdated extends EventRsvpConfirmed
{
    public function template(): EmailTemplate
    {
        return self::templateFor($this->rsvp->event);
    }

    public static function templateFor(StoreEvent $event): EmailTemplate
    {
        return $event->isCancelled() ? EmailTemplate::EventCancelled : EmailTemplate::EventChanged;
    }
}
