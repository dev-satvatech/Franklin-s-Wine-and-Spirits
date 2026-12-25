<?php

namespace Database\Factories;

use App\Enums\EventRsvpStatus;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreEventRsvp>
 */
class StoreEventRsvpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_event_id' => StoreEvent::factory()->rsvp(),
            'store_event_rsvp_name' => fake()->name(),
            'store_event_rsvp_email' => fake()->unique()->safeEmail(),
            'store_event_rsvp_phone' => '(615) 555-0100',
            'store_event_rsvp_guests' => 2,
            'store_event_rsvp_status' => EventRsvpStatus::Confirmed,
            'store_event_rsvp_age_confirmed_at' => now(),
            'store_event_rsvp_emailed_at' => now(),
        ];
    }
}
