<?php

namespace App\Services\DoorDash;

use App\Enums\DeliveryStatus;

/** DoorDash's statuses and event names as our own status, and in plain words. */
final class DoorDashWords
{
    /** delivery_status of the API => our status, words. "created" comes back when a driver gives the delivery up. */
    private const STATUSES = [
        'quote' => [DeliveryStatus::Quoted, 'not booked, only a rate'],
        'created' => [DeliveryStatus::Requested, 'looking for a driver'],
        'confirmed' => [DeliveryStatus::Assigned, 'a driver accepted the delivery'],
        'enroute_to_pickup' => [DeliveryStatus::Assigned, 'the driver is on the way to the store'],
        'arrived_at_pickup' => [DeliveryStatus::Assigned, 'the driver is at the store'],
        'picked_up' => [DeliveryStatus::PickedUp, 'the driver picked the order up'],
        'enroute_to_dropoff' => [DeliveryStatus::PickedUp, 'the driver is on the way to the customer'],
        'arrived_at_dropoff' => [DeliveryStatus::PickedUp, 'the driver is at the customer'],
        'delivered' => [DeliveryStatus::Delivered, 'delivered'],
        'cancelled' => [DeliveryStatus::Cancelled, 'cancelled'],
        'enroute_to_return' => [DeliveryStatus::Returning, 'the driver is bringing the order back'],
        'arrived_at_return' => [DeliveryStatus::Returning, 'the driver is back at the store'],
        'returned' => [DeliveryStatus::Returned, 'returned to the store'],
    ];

    /** Webhook event => delivery_status with the same meaning. Names are compared in lower case. */
    private const EVENTS = [
        'dasher_confirmed' => 'confirmed',
        'dasher_enroute_to_pickup' => 'enroute_to_pickup',
        'dasher_confirmed_pickup_arrival' => 'arrived_at_pickup',
        'dasher_picked_up' => 'picked_up',
        'dasher_enroute_to_dropoff' => 'enroute_to_dropoff',
        'dasher_confirmed_dropoff_arrival' => 'arrived_at_dropoff',
        'dasher_dropped_off' => 'delivered',
        'delivery_cancelled' => 'cancelled',
        'delivery_return_initialized' => 'enroute_to_return',
        'dasher_enroute_to_return' => 'enroute_to_return',
        'dasher_confirmed_return_arrival' => 'arrived_at_return',
        'delivery_returned' => 'returned',
    ];

    /** Our status for a status or an event; null: it says nothing about the status. */
    public static function meaning(string $word): ?DeliveryStatus
    {
        $word = strtolower($word);

        return (self::STATUSES[self::EVENTS[$word] ?? $word] ?? null)[0] ?? null;
    }

    /** "the driver is at the store"; an unknown word as DoorDash wrote it, without the underscores. */
    public static function status(string $word): string
    {
        $word = strtolower($word);

        return (self::STATUSES[self::EVENTS[$word] ?? $word] ?? null)[1] ?? str_replace('_', ' ', $word);
    }
}
