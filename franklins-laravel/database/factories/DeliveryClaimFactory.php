<?php

namespace Database\Factories;

use App\Models\DeliveryClaim;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryClaim>
 */
class DeliveryClaimFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'delivery_claim_name' => fake()->name(),
            'delivery_claim_email' => fake()->unique()->safeEmail(),
            'delivery_claim_phone' => '(615) 555-0100',
            'delivery_claim_order_number' => '100007',
            'delivery_claim_address' => '12 Main Street, Lebanon, TN 37087',
            'delivery_claim_method' => 'Delivery',
            'delivery_claim_type' => 'Damage',
            'delivery_claim_reason' => 'One bottle arrived broken.',
            'delivery_claim_wants' => 'Replacement',
        ];
    }
}
