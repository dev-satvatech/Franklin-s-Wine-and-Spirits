<?php

namespace App\Enums;

/**
 * Order status (D008, approved with the Phase 10 plan, D048). New web orders are "received"; staff move
 * them on from the admin panel (Phase 11). The confirmation page shows them as the design's status line.
 */
enum OrderStatus: string
{
    case Received = 'received';
    case BeingPacked = 'being_packed';
    case ReadyForPickup = 'ready_for_pickup';
    case OutForDelivery = 'out_for_delivery';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Order received',
            self::BeingPacked => 'Being packed',
            self::ReadyForPickup => 'Ready for pickup',
            self::OutForDelivery => 'Out for delivery',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }
}
