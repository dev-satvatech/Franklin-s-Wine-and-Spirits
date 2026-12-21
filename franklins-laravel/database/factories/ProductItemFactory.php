<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductItem>
 */
class ProductItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_family_id' => ProductFamily::factory(),
            'product_item_gtin' => null,
            'product_item_volume' => fake()->randomElement([375, 750, 1000, 1750]),
            'product_item_volume_unit' => 'ml',
            'product_item_pack_count' => 1,
            'product_item_container' => 'bottle',
            'product_item_status' => ProductStatus::Draft,
        ];
    }

    /** A multi-pack, e.g. 6 x 12 oz cans = 72 oz. */
    public function pack(int $count = 6, float $single = 12, string $unit = 'oz'): static
    {
        return $this->state([
            'product_item_volume' => $count * $single,
            'product_item_volume_unit' => $unit,
            'product_item_single_volume' => $single,
            'product_item_single_volume_unit' => $unit,
            'product_item_pack_count' => $count,
            'product_item_pack_note' => "{$count}-pack cans",
            'product_item_container' => 'can',
        ]);
    }
}
