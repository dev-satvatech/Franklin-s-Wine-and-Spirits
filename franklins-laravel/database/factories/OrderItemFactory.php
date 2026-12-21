<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->randomFloat(2, 5, 80);

        return [
            'order_id' => Order::factory(),
            'order_item_name' => fake()->words(3, true),
            'order_item_size_label' => '750ml',
            'order_item_unit_price' => $price,
            'order_item_regular_price' => $price,
            'order_item_quantity' => 1,
            'order_item_line_total' => $price,
        ];
    }
}
