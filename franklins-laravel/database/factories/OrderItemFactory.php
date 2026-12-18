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
            'name' => fake()->words(3, true),
            'size_label' => '750ml',
            'unit_price' => $price,
            'regular_price' => $price,
            'quantity' => 1,
            'line_total' => $price,
        ];
    }
}
