<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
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
            'category_id' => Category::factory(),
            // Same department as the category; set department_id yourself when category_id is null.
            'department_id' => fn (array $attributes) => $attributes['category_id']
                ? Category::find($attributes['category_id'])->department_id
                : Department::factory(),
            'brand_id' => Brand::factory(),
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
