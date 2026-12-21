<?php

namespace Database\Factories;

use App\Enums\AddressType;
use App\Models\Order;
use App\Models\OrderAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderAddress>
 */
class OrderAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'order_address_type' => AddressType::Shipping,
            'order_address_first_name' => fake()->firstName(),
            'order_address_last_name' => fake()->lastName(),
            'order_address_line_1' => fake()->streetAddress(),
            'order_address_city' => fake()->city(),
            'order_address_state' => 'TN',
            'order_address_postal_code' => fake()->numerify('37###'),
            'order_address_country' => 'US',
        ];
    }

    public function billing(): static
    {
        return $this->state(['order_address_type' => AddressType::Billing]);
    }
}
