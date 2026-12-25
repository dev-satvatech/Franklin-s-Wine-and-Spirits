<?php

namespace Database\Factories;

use App\Models\ProductFamily;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductReview>
 */
class ProductReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_family_id' => ProductFamily::factory(),
            'user_id' => User::factory(),
            'product_review_rating' => fake()->numberBetween(1, 5),
            'product_review_comment' => fake()->sentence(),
            'product_review_is_verified' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['product_review_status' => 'hidden']);
    }
}
