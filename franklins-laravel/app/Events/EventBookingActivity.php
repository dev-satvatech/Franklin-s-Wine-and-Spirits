<?php

namespace App\Events;

use App\Enums\BookingNotificationType;
use App\Models\StoreEventRsvp;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Something happened to a booking for a store event: made, its number of guests changed, or cancelled (EventRsvps). */
class EventBookingActivity implements ShouldDispatchAfterCommit
{
    /**
     * @param  User|null  $staff  who did it; null = the guest
     * @param  int|null  $guestsBefore  when the number of guests changed
     */
    public function __construct(
        public readonly BookingNotificationType $type,
        public readonly StoreEventRsvp $booking,
        public readonly ?User $staff = null,
        public readonly ?int $guestsBefore = null,
    ) {}
}
