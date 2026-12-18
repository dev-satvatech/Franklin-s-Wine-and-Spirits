<?php

namespace Database\Factories;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('TEST-#####'),
            'user_id' => null,
            'store_id' => Store::factory(),
            'status' => OrderStatus::Received,
            'fulfilment' => Fulfilment::Pickup,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->safeEmail(),
            'phone' => '+1615555'.fake()->numerify('####'),
            'subtotal' => 0,
            'total' => 0,
            'age_confirmed_at' => now(),
            'placed_at' => now(),
        ];
    }

    public function delivery(): static
    {
        return $this->state([
            'fulfilment' => Fulfilment::Delivery,
            'street' => fake()->streetAddress(),
            'city' => fake()->city(),
            'zip' => fake()->numerify('37###'),
        ]);
    }
}
