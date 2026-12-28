<?php

namespace App\Services\Events;

use App\Models\StoreEvent;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonInterface;

/** The Guests card of an event as rows of a CSV file: the same bookings in the same order, cancelled ones last. */
class GuestListExport
{
    public const HEADINGS = ['Name', 'Email', 'Phone', 'Guests', 'Status', 'Booked', 'Cancelled'];

    /** @return \Generator<int, list<string|int|null>> */
    public function rows(StoreEvent $event): \Generator
    {
        foreach ($event->guestList() as $rsvp) {
            yield [
                $rsvp->store_event_rsvp_name,
                $rsvp->store_event_rsvp_email,
                $rsvp->store_event_rsvp_phone,
                $rsvp->store_event_rsvp_guests,
                $rsvp->isConfirmed() ? 'Confirmed' : 'Cancelled',
                $this->local($rsvp->store_event_rsvp_created_at),
                $this->local($rsvp->store_event_rsvp_cancelled_at),
            ];
        }
    }

    private function local(?CarbonInterface $time): ?string
    {
        return $time?->copy()->setTimezone(StoreSettings::timezone())->format('Y-m-d H:i');
    }
}
