<?php

namespace Database\Factories;

use App\Models\EventEnquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventEnquiry>
 */
class EventEnquiryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'event_enquiry_first_name' => fake()->firstName(),
            'event_enquiry_last_name' => fake()->lastName(),
            'event_enquiry_email' => fake()->unique()->safeEmail(),
            'event_enquiry_phone' => '(615) 555-0100',
            'event_enquiry_contact_by' => 'Email',
            'event_enquiry_type' => 'Wedding or reception',
            'event_enquiry_date' => now()->addMonths(3)->toDateString(),
            'event_enquiry_guests' => 120,
            'event_enquiry_hours' => '5 hours',
            'event_enquiry_venue' => 'Lebanon, TN',
            'event_enquiry_drinks' => ['Wine', 'Beer'],
            'event_enquiry_budget' => '$1,000 to $2,500',
            'event_enquiry_fulfilment' => 'Delivery',
            'event_enquiry_details' => 'We would like help choosing the wines.',
            'event_enquiry_age_confirmed_at' => now(),
        ];
    }
}
