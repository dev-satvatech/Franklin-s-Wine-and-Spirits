<?php

namespace Database\Factories;

use App\Models\HomeBanner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeBanner>
 */
class HomeBannerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'home_banner_alt' => fake()->unique()->sentence(4),
            'home_banner_url' => null,
            'home_banner_sort_order' => 1,
            'home_banner_default_image' => 'assets/img/banners/banner-1-desktop.webp',
        ];
    }

    public function disabled(): static
    {
        return $this->state(['home_banner_is_active' => false]);
    }
}
