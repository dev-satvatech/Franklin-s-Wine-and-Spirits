<?php

namespace App\Enums;

use App\Models\Role;

/** What can happen to a booking for one of the store's events. Each is fired as an EventBookingActivity by App\Services\Events\EventRsvps. */
enum BookingNotificationType: string implements StaffNotificationType
{
    case Created = 'event_booking_created';
    case Updated = 'event_booking_updated';
    case Cancelled = 'event_booking_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Event booking created',
            self::Updated => 'Event booking updated',
            self::Cancelled => 'Event booking cancelled',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Created => 'A guest booked an event on the website, or staff added a booking.',
            self::Updated => 'Staff changed the number of guests of a booking.',
            self::Cancelled => 'A guest or staff cancelled a booking.',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Created => 'success',
            self::Updated => 'neutral',
            self::Cancelled => 'danger',
        };
    }

    public function permission(): string
    {
        return 'events.view';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }

    public function defaultRoles(): array
    {
        return [Role::SUPER_ADMIN, Role::ADMIN, Role::SHOP_MANAGER];
    }
}
