<?php

namespace Database\Factories;

use App\Enums\AddressType;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserAddress>
 */
class UserAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'user_address_type' => AddressType::Shipping,
            'user_address_first_name' => fake()->firstName(),
            'user_address_last_name' => fake()->lastName(),
            'user_address_line_1' => fake()->streetAddress(),
            'user_address_city' => fake()->city(),
            'user_address_state' => 'TN',
            'user_address_postal_code' => fake()->numerify('37###'),
            'user_address_country' => 'US',
            'user_address_is_default' => false,
        ];
    }
}
