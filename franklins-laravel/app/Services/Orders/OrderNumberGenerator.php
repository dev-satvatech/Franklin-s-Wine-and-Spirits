<?php

namespace App\Services\Orders;

use App\Models\Order;

/**
 * Gives each new order the next whole number: 100001, 100002, … with no gaps (D042).
 *
 * Call it inside the same database transaction that saves the order. The row lock taken by
 * lockForUpdate() makes a second checkout wait until the first one commits, so two orders can
 * never get the same number; the unique index on orders.order_number is the final safety net.
 */
class OrderNumberGenerator
{
    public const FIRST_NUMBER = 100001;

    public function next(): int
    {
        $last = Order::query()
            ->lockForUpdate()
            ->orderByDesc('order_number')
            ->value('order_number');

        return $last === null ? self::FIRST_NUMBER : ((int) $last) + 1;
    }

    /** How the number is shown to customers, e.g. "#100001". */
    public static function display(int $number): string
    {
        return '#'.$number;
    }
}
