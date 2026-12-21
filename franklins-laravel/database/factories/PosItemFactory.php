<?php

namespace Database\Factories;

use App\Models\PosItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PosItem>
 */
class PosItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pos_item_bottlepos_id' => fake()->unique()->numerify('#####'),
            'product_item_id' => null,
            'pos_item_name' => strtoupper(fake()->words(2, true)),
            'pos_item_department' => 'LIQUOR',
            'pos_item_price' => fake()->randomFloat(2, 5, 120),
            'pos_item_sale_price' => null,
            'pos_item_qty_on_hand' => fake()->numberBetween(0, 40),
            'pos_item_is_active' => true,
        ];
    }
}
