<?php

namespace App\Enums;

/**
 * Order status (D008, approved with the Phase 10 plan, D048). New web orders are "received"; staff move
 * them on in the Admin Panel, by the rules in OrderWorkflow. The confirmation page shows them as the design's status line.
 */
enum OrderStatus: string
{
    case Received = 'received';
    case BeingPacked = 'being_packed';
    case ReadyForPickup = 'ready_for_pickup';
    case OutForDelivery = 'out_for_delivery';
    /** The delivery did not work out: staff send it again or cancel the order (D119). */
    case DeliveryFailed = 'delivery_failed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /** The status as the customer reads it. A delivery that waits for its driver is not "ready for pickup" to them. */
    public function customerLabel(Fulfilment $fulfilment): string
    {
        return $this === self::ReadyForPickup && $fulfilment === Fulfilment::Delivery ? self::BeingPacked->label() : $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Order received',
            self::BeingPacked => 'Being packed',
            self::ReadyForPickup => 'Ready for pickup',
            self::OutForDelivery => 'Out for delivery',
            self::DeliveryFailed => 'Delivery failed',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }
}
