<?php

namespace Database\Factories;

use App\Enums\StoreEventStatus;
use App\Enums\StoreEventType;
use App\Models\StoreEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreEvent>
 */
class StoreEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_event_title' => 'Test event '.fake()->unique()->numberBetween(1, 1_000_000),
            'store_event_slug' => fake()->unique()->slug(3).'-'.fake()->unique()->numberBetween(1, 1_000_000),
            'store_event_type' => StoreEventType::Tasting,
            'store_event_status' => StoreEventStatus::Published,
            'store_event_starts_at' => now()->addDays(7)->startOfMinute(),
            'store_event_ends_at' => now()->addDays(7)->addHours(2)->startOfMinute(),
        ];
    }

    /** With RSVP, for as many guests as given. */
    public function rsvp(?int $capacity = null): static
    {
        return $this->state(['store_event_rsvp_enabled' => true, 'store_event_capacity' => $capacity]);
    }
}
