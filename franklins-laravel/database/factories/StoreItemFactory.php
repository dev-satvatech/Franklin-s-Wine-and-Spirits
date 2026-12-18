<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\StoreItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreItem>
 */
class StoreItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'pos_item_id' => fake()->unique()->numerify('POS-#####'),
            'product_item_id' => null,
            'pos_name' => strtoupper(fake()->words(2, true)),
            'pos_department' => 'LIQUOR',
            'price' => fake()->randomFloat(2, 5, 120),
            'sale_price' => null,
            'qty_on_hand' => fake()->numberBetween(0, 40),
            'is_active_pos' => true,
        ];
    }
}
