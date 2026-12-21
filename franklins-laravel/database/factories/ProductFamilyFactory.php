<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductFamily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductFamily>
 */
class ProductFamilyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'product_family_name' => fake()->words(3, true),
            'product_family_slug' => fake()->unique()->slug(3),
            'product_family_status' => ProductStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(['product_family_status' => ProductStatus::Published]);
    }
}
