<?php

namespace App\Enums;

/** DoorDash has two separate worlds, each with its own credentials. In Sandbox no driver comes and nothing is charged. */
enum DoorDashEnvironment: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';

    /** May its deliveries change orders and email customers? Sandbox only does on a copy of the website, never on the live one. */
    public function changesOrders(): bool
    {
        return $this === self::Production || in_array(app()->environment(), config('doordash.sandbox_changes_orders_in'), true);
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
