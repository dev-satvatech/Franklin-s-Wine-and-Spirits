<?php

namespace App\Enums;

use App\Models\Role;

/**
 * The order events staff can be notified about. Who gets each one is set in the Admin Panel (NotificationTypes); the
 * values here apply until then. A new case shows up on that page by itself; it needs an OrderActivity event to fire it.
 */
enum OrderNotificationType: string implements StaffNotificationType
{
    case Created = 'order_created';
    case Updated = 'order_updated';
    case StatusChanged = 'order_status_changed';
    case DeliveryFailed = 'order_delivery_failed';
    case CourierCancelled = 'order_courier_cancelled';
    case CourierReturning = 'order_courier_returning';
    case Cancelled = 'order_cancelled';
    case Refunded = 'order_refunded';

    /** The event behind a status change. */
    public static function forStatusChange(OrderStatus $to): self
    {
        return match (true) {
            $to === OrderStatus::Cancelled => self::Cancelled,
            $to === OrderStatus::Refunded => self::Refunded,
            $to === OrderStatus::DeliveryFailed => self::DeliveryFailed,
            default => self::StatusChanged,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Order created',
            self::Updated => 'Order updated',
            self::StatusChanged => 'Order status changed',
            self::DeliveryFailed => 'Delivery failed',
            self::CourierCancelled => 'DoorDash delivery cancelled',
            self::CourierReturning => 'DoorDash return',
            self::Cancelled => 'Order cancelled',
            self::Refunded => 'Order refunded',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Created => 'A customer placed an order on the website.',
            self::Updated => 'Staff saved changes with Edit order: items, contact details, time or address.',
            self::StatusChanged => 'An order moved to its next step, such as Preparing or Completed.',
            self::DeliveryFailed => 'Staff marked a delivery as failed. DoorDash’s failed deliveries have their own notifications.',
            self::CourierCancelled => 'DoorDash cancelled a booked driver. The order is then Delivery failed, not cancelled.',
            self::CourierReturning => 'A DoorDash driver could not deliver an order and brings it back, or is back.',
            self::Cancelled => 'Staff cancelled an order.',
            self::Refunded => 'An admin recorded a refund.',
        };
    }

    /** The colour of its label in the Admin Panel. */
    public function pill(): string
    {
        return match ($this) {
            self::Created => 'success',
            self::DeliveryFailed, self::CourierCancelled, self::CourierReturning, self::Cancelled, self::Refunded => 'danger',
            default => 'neutral',
        };
    }

    public function permission(): string
    {
        return 'orders.view';
    }

    /** Status changes start off: every order has several, made by staff themselves. */
    public function enabledByDefault(): bool
    {
        return $this !== self::StatusChanged;
    }

    /** @return list<string> only admins can refund, so only they are told about it at first */
    public function defaultRoles(): array
    {
        return $this === self::Refunded ? [Role::SUPER_ADMIN, Role::ADMIN] : [Role::SUPER_ADMIN, Role::ADMIN, Role::SHOP_MANAGER];
    }
}
