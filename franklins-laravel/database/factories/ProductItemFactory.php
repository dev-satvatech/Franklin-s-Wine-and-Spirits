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
            'gtin' => null,
            'size_ml' => fake()->randomElement([375, 750, 1000, 1750]),
            'pack_qty' => 1,
            'container' => 'bottle',
            'status' => ProductStatus::Draft,
        ];
    }
}
