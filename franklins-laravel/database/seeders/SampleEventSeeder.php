<?php

namespace Database\Seeders;

use App\Enums\StoreEventStatus;
use App\Enums\StoreEventType;
use App\Models\StoreEvent;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;

/**
 * Ten test events for /events and the Admin Panel, one per scenario, with dates around today. Slugs start with "test-" so they are easy
 * to spot. Not part of DatabaseSeeder: run it by name (docs/events.md). Running it again adds the missing ones and changes nothing else.
 */
class SampleEventSeeder extends Seeder
{
    use SeedsDummyData;

    public function run(): void
    {
        if (! $this->guardDummyData()) {
            return;
        }

        $location = app(StoreDetails::class)->all()['address'];
        $added = 0;
        foreach ($this->events() as $slug => [$title, $type, $day, $from, $to, $summary, $more]) {
            $start = CarbonImmutable::now(StoreSettings::timezone())->startOfDay()->addDays($day);
            $event = StoreEvent::query()->firstOrCreate(['store_event_slug' => "test-{$slug}"], $more + [
                'store_event_title' => $title,
                'store_event_type' => $type,
                'store_event_status' => StoreEventStatus::Published,
                'store_event_summary' => $summary,
                'store_event_description' => '<p>'.self::DUMMY_NOTE.'</p>',
                'store_event_starts_at' => $start->setTimeFromTimeString($from)->utc(),
                'store_event_location' => $location,
                'store_event_ends_at' => $start->setTimeFromTimeString($to)->utc(),
            ]);
            $added += (int) $event->wasRecentlyCreated;
        }
        $this->command?->info("{$added} test events added.");
    }

    /** @return array<string, array{string, StoreEventType, int, string, string, string, array<string, mixed>}> title, type, days from today, start, end, summary, other fields */
    private function events(): array
    {
        $rsvp = fn (?int $places, ?int $group = null) => ['store_event_rsvp_enabled' => true, 'store_event_capacity' => $places, 'store_event_rsvp_max_guests' => $group];

        return [
            'bourbon-tasting' => ['Test Bourbon Tasting', StoreEventType::Tasting, 3, '18:00', '20:00', 'A price, booking and 24 places, up to 4 people each.', ['store_event_price' => 15] + $rsvp(24, 4)],
            'wine-friday' => ['Test Wine Friday', StoreEventType::Tasting, 7, '17:00', '19:00', 'Free, without booking.', ['store_event_price' => 0]],
            'cocktail-class' => ['Test Cocktail Class', StoreEventType::ClassEvent, 7, '19:30', '21:00', 'Same day as another event, with only 2 places.', ['store_event_price' => 35] + $rsvp(2)],
            'open-house' => ['Test Open House', StoreEventType::Special, 10, '12:00', '16:00', 'No price shown, booking without a limit.', $rsvp(null)],
            'beer-tasting' => ['Test Beer Tasting', StoreEventType::Tasting, 14, '16:00', '18:00', 'No price and no booking.', []],
            'cancelled-tasting' => ['Test Cancelled Tasting', StoreEventType::Tasting, 17, '18:00', '20:00', 'Stays on the website, marked as cancelled.', ['store_event_status' => StoreEventStatus::Cancelled, 'store_event_price' => 10]],
            'wine-class' => ['Test Wine Class', StoreEventType::ClassEvent, 24, '18:30', '20:30', 'Free, with booking and 12 places.', ['store_event_price' => 0] + $rsvp(12, 2)],
            'anniversary-party' => ['Test Anniversary Party', StoreEventType::Special, 38, '14:00', '18:00', 'More than a month away, at a place of its own.', ['store_event_price' => 20, 'store_event_location' => 'Test location'] + $rsvp(60)],
            'draft-class' => ['Test Draft Class', StoreEventType::ClassEvent, 30, '18:00', '20:00', 'Only in the Admin Panel, because it is a draft.', ['store_event_status' => StoreEventStatus::Draft, 'store_event_price' => 25]],
            'past-tasting' => ['Test Past Tasting', StoreEventType::Tasting, -6, '18:00', '20:00', 'Over: only in the calendar.', ['store_event_price' => 12]],
        ];
    }
}
