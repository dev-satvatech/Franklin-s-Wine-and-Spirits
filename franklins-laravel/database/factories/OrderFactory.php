<?php

namespace Database\Factories;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_number' => fake()->unique()->numberBetween(900000, 999999),
            'user_id' => null,
            'order_status' => OrderStatus::Received,
            'order_fulfilment' => Fulfilment::Pickup,
            'order_first_name' => fake()->firstName(),
            'order_last_name' => fake()->lastName(),
            'order_email' => fake()->safeEmail(),
            'order_phone' => '+1615555'.fake()->numerify('####'),
            'order_billing_same_as_shipping' => true,
            'order_subtotal' => 0,
            'order_total' => 0,
            'order_age_confirmed_at' => now(),
            'order_placed_at' => now(),
        ];
    }

    public function delivery(): static
    {
        return $this->state(['order_fulfilment' => Fulfilment::Delivery]);
    }
}
