<?php

namespace App\Services\Admin;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;

/**
 * How the Admin Panel names and colours the order statuses. The staff words (New, Preparing) differ from the
 * customer's (Order received, Being packed); the stored values are the same.
 */
final class OrderStatusView
{
    /** ?status= in the address => status, in tab order. */
    public const TABS = [
        'new' => OrderStatus::Received,
        'preparing' => OrderStatus::BeingPacked,
        'ready' => OrderStatus::ReadyForPickup,
        'out_for_delivery' => OrderStatus::OutForDelivery,
        'delivery_failed' => OrderStatus::DeliveryFailed,
        'completed' => OrderStatus::Completed,
        'cancelled' => OrderStatus::Cancelled,
        'refunded' => OrderStatus::Refunded,
    ];

    /** The tabs of orders that still need work. */
    public const OPEN = ['new', 'preparing', 'ready', 'out_for_delivery', 'delivery_failed'];

    public static function label(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Received => 'New',
            OrderStatus::BeingPacked => 'Preparing',
            default => $status->label(),
        };
    }

    /** The end of the design's CSS class, e.g. "status--new". */
    public static function css(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Received => 'new',
            OrderStatus::BeingPacked => 'preparing',
            OrderStatus::ReadyForPickup => 'ready',
            OrderStatus::OutForDelivery => 'delivery',
            OrderStatus::DeliveryFailed => 'failed',
            OrderStatus::Completed => 'completed',
            OrderStatus::Cancelled, OrderStatus::Refunded => 'cancelled',
        };
    }

    /** The staff button that moves an order to this status. */
    public static function action(OrderStatus $to, Fulfilment $fulfilment): string
    {
        return match ($to) {
            OrderStatus::BeingPacked => 'Accept',
            OrderStatus::ReadyForPickup => 'Mark ready',
            OrderStatus::OutForDelivery => 'Out for delivery',
            OrderStatus::Completed => $fulfilment === Fulfilment::Pickup ? 'Picked up' : 'Delivered',
            default => self::label($to),
        };
    }
}
