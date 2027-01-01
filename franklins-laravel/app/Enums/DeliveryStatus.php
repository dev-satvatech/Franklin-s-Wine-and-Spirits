<?php

namespace App\Enums;

/**
 * Our own simple status of a courier trip. The partner's exact words are in deliveries.delivery_partner_status.
 */
enum DeliveryStatus: string
{
    /** Only a price: nothing is booked. */
    case Quoted = 'quoted';
    /** The booking was sent and DoorDash's answer is not here yet, or got lost. */
    case Booking = 'booking';
    case Requested = 'requested';
    case Assigned = 'assigned';
    case PickedUp = 'picked_up';
    case Returning = 'returning';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    /** A driver is booked, or may be: no other one can be booked for the order. */
    public const ACTIVE = [self::Booking, self::Requested, self::Assigned, self::PickedUp, self::Returning];

    /** The ones staff can filter by: everything that was booked. */
    public const BOOKED = [self::Booking, self::Requested, self::Assigned, self::PickedUp, self::Returning, self::Delivered, self::Returned, self::Cancelled, self::Failed];

    public function label(): string
    {
        return match ($this) {
            self::Quoted => 'Rate only',
            self::Booking => 'Checking the booking',
            self::Requested => 'Looking for a driver',
            self::Assigned => 'Driver assigned',
            self::PickedUp => 'Picked up',
            self::Returning => 'Returning',
            self::Delivered => 'Delivered',
            self::Returned => 'Returned',
            self::Cancelled => 'Cancelled',
            self::Failed => 'Booking failed',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Delivered => 'success',
            self::Cancelled, self::Failed, self::Returned => 'danger',
            self::Returning, self::Booking => 'warning',
            self::Quoted => 'neutral',
            default => 'info',
        };
    }

    /**
     * May news from DoorDash move a trip from this status to that one? Events can come late or in another order, so a trip only goes
     * forward. What is over stays over, except that a cancelled trip can still be brought back to the store.
     */
    public function canBecome(self $to): bool
    {
        return match ($this) {
            self::Quoted, self::Booking, self::Failed => ! in_array($to, [self::Quoted, self::Booking, self::Failed], true),
            self::Requested => in_array($to, [self::Assigned, self::PickedUp, self::Delivered, self::Returning, self::Returned, self::Cancelled], true),
            self::Assigned => in_array($to, [self::PickedUp, self::Delivered, self::Returning, self::Returned, self::Cancelled], true),
            self::PickedUp => in_array($to, [self::Delivered, self::Returning, self::Returned, self::Cancelled], true),
            self::Returning => in_array($to, [self::Returned, self::Cancelled], true),
            self::Cancelled => in_array($to, [self::Returning, self::Returned], true),
            self::Delivered, self::Returned => false,
        };
    }

    public function isActive(): bool
    {
        return in_array($this, self::ACTIVE, true);
    }
}
