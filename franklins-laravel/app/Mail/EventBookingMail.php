<?php

namespace App\Mail;

use App\Models\StoreEventRsvp;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use App\Services\Events\EventRsvps;
use App\Services\Events\EventSettings;
use App\Services\Settings\StoreDetails;
use Illuminate\Support\Facades\URL;

/** What the emails about a booking share: the event, the booking and the links. */
abstract class EventBookingMail extends TemplateMail
{
    public function __construct(public StoreEventRsvp $rsvp) {}

    /** @return array<string, string> the table with the details, label => value */
    abstract protected function rows(): array;

    protected function values(): EmailValues
    {
        $rsvp = $this->rsvp;
        $event = $rsvp->event;

        return EmailContent::booking(
            [
                'guest_name' => $rsvp->store_event_rsvp_name,
                'customer_name' => $rsvp->store_event_rsvp_name,
                'customer_email' => (string) $rsvp->store_event_rsvp_email,
                'customer_phone' => (string) $rsvp->store_event_rsvp_phone,
                'event_title' => $event->store_event_title,
                'event_date' => $event->dateLabel(),
                'event_time' => (string) $event->timeLabel(),
                'event_place' => (string) $event->place(),
                'guest_count' => (string) $rsvp->store_event_rsvp_guests,
            ],
            $this->rows(),
            route('events.show', $event->store_event_slug),
            app(EventRsvps::class)->guestCanCancel($event) ? [
                'url' => URL::signedRoute('events.rsvp.cancel', ['rsvp' => $rsvp->getKey()]),
                'until' => app(EventSettings::class)->cancelUntil($event)?->format('D, M j, g:i A'),
            ] : null,
            route('admin.events.show', $event),
            app(StoreDetails::class)->all()['phone'],
        );
    }
}
