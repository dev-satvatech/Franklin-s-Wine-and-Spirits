<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    public function definition(): array
    {
        return [
            'brand_name' => fake()->unique()->company(),
            'brand_slug' => fake()->unique()->slug(2),
            'brand_is_active' => true,
        ];
    }
}
