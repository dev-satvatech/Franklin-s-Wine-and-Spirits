<?php

namespace Database\Factories;

use App\Models\ProductTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductTag>
 */
class ProductTagFactory extends Factory
{
    public function definition(): array
    {
        $name = ucwords(fake()->unique()->words(2, true));

        return [
            'product_tag_name' => $name,
            'product_tag_slug' => null,
            'product_tag_bg_color' => '#7a1f2b',
            'product_tag_text_color' => '#ffffff',
            'product_tag_is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['product_tag_is_active' => false]);
    }
}
