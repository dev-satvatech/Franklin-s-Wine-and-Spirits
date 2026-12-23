<?php

namespace Database\Factories;

use App\Models\SiteNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteNotification>
 */
class SiteNotificationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'site_notification_title' => fake()->sentence(4),
            'site_notification_body' => fake()->sentence(15),
            'site_notification_url' => null,
            'site_notification_published_at' => now(),
        ];
    }

    public function hidden(): static
    {
        return $this->state(['site_notification_published_at' => null]);
    }
}
