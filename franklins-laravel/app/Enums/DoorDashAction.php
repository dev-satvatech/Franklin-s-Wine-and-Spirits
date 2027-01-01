<?php

namespace App\Enums;

/** What a line of the DoorDash log is about. */
enum DoorDashAction: string
{
    case Rate = 'rate_request';
    case Booking = 'booking';
    case Cancellation = 'cancellation';
    case StatusCheck = 'status_check';
    case Webhook = 'webhook';
    case OrderUpdate = 'order_update';
    case Email = 'email';
    case ConnectionTest = 'connection_test';

    public function label(): string
    {
        return match ($this) {
            self::Rate => 'Rate request',
            self::Booking => 'Booking',
            self::Cancellation => 'Cancellation',
            self::StatusCheck => 'Status check',
            self::Webhook => 'Webhook',
            self::OrderUpdate => 'Order update',
            self::Email => 'Email',
            self::ConnectionTest => 'Connection test',
        };
    }
}
