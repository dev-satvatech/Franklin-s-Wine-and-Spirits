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
        'completed' => OrderStatus::Completed,
        'cancelled' => OrderStatus::Cancelled,
    ];

    /** The tabs of orders that still need work. */
    public const OPEN = ['new', 'preparing', 'ready', 'out_for_delivery'];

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
            OrderStatus::Completed => 'completed',
            OrderStatus::Cancelled => 'cancelled',
        };
    }

    /** The staff button for the next step, or null when the order is finished. */
    public static function nextAction(OrderStatus $status, Fulfilment $fulfilment): ?string
    {
        $pickup = $fulfilment === Fulfilment::Pickup;

        return match ($status) {
            OrderStatus::Received => 'Accept',
            OrderStatus::BeingPacked => $pickup ? 'Mark ready' : 'Out for delivery',
            OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery => $pickup ? 'Picked up' : 'Delivered',
            OrderStatus::Completed, OrderStatus::Cancelled => null,
        };
    }

    /** @return list<OrderStatus> the steps an order goes through */
    public static function steps(Fulfilment $fulfilment): array
    {
        return [
            OrderStatus::Received,
            OrderStatus::BeingPacked,
            $fulfilment === Fulfilment::Pickup ? OrderStatus::ReadyForPickup : OrderStatus::OutForDelivery,
            OrderStatus::Completed,
        ];
    }
}
