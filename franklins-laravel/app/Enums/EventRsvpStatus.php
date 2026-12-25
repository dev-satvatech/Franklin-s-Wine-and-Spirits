<?php

namespace App\Enums;

/** store_event_rsvps.store_event_rsvp_status. Only confirmed ones take places. */
enum EventRsvpStatus: string
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
}
