<?php

namespace App\Enums;

/** Who takes a delivery order to the customer. Staff choose it; no courier is booked from here (D034). */
enum DeliveryMethod: string
{
    case Self = 'self';
    case Uber = 'uber';
    case DoorDash = 'doordash';

    public function label(): string
    {
        return match ($this) {
            self::Self => 'Self delivery',
            self::Uber => 'Uber',
            self::DoorDash => 'DoorDash',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Self => 'Store driver',
            self::Uber => 'Uber Direct courier',
            self::DoorDash => 'DoorDash Drive Dasher',
        };
    }
}
