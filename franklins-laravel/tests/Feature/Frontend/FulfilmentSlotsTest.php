<?php

namespace Tests\Feature\Frontend;

use App\Services\Orders\FulfilmentSlots;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pickup and delivery times are built on the server in store time (America/Chicago), from the hours in the
 * options table, or config/store.php while those are not set (as here).
 */
class FulfilmentSlotsTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $chicagoTime): CarbonImmutable
    {
        // Monday 21 December 2026 in the store's time zone.
        return CarbonImmutable::parse('2026-12-21 '.$chicagoTime, 'America/Chicago');
    }

    public function test_pickup_starts_15_minutes_out_and_ends_15_minutes_before_closing(): void
    {
        $days = app(FulfilmentSlots::class)->days('pickup', $this->at('10:07'));

        $this->assertSame('2026-12-21', $days[0]['value']);
        $this->assertSame('Today', $days[0]['label']);
        $this->assertSame('10:30', $days[0]['times'][0]['value']);
        $this->assertSame('10:30 AM', $days[0]['times'][0]['label']);
        $this->assertSame('20:45', end($days[0]['times'])['value']);
        $this->assertSame('Tomorrow', $days[1]['label']);
        $this->assertSame('09:00', $days[1]['times'][0]['value']);
        $this->assertCount(7, $days);
    }

    public function test_delivery_uses_one_hour_windows_an_hour_out(): void
    {
        $days = app(FulfilmentSlots::class)->days('delivery', $this->at('10:07'));

        $this->assertSame('11:30', $days[0]['times'][0]['value']);
        $this->assertSame('11:30 AM to 12:30 PM', $days[0]['times'][0]['label']);
        $this->assertSame('19:30', end($days[0]['times'])['value']);
        $this->assertSame('09:30', $days[1]['times'][0]['value']);
    }

    public function test_today_is_left_out_after_closing(): void
    {
        $days = app(FulfilmentSlots::class)->days('pickup', $this->at('20:50'));

        $this->assertSame('2026-12-22', $days[0]['value']);
    }

    public function test_server_time_zone_does_not_change_the_store_times(): void
    {
        // 16:07 UTC is 10:07 in Chicago.
        $days = app(FulfilmentSlots::class)->days('pickup', CarbonImmutable::parse('2026-12-21 16:07', 'UTC'));

        $this->assertSame('10:30', $days[0]['times'][0]['value']);
    }

    public function test_only_offered_slots_resolve(): void
    {
        $slots = app(FulfilmentSlots::class);
        $now = $this->at('10:07');

        $chosen = $slots->resolve('pickup', '2026-12-22', '15:15', $now);
        $this->assertNotNull($chosen);
        $this->assertSame('2026-12-22 21:15', $chosen->utc()->format('Y-m-d H:i'));
        $this->assertSame('Tue, Dec 22, 3:15 PM', $slots->describe('pickup', $chosen));
        $this->assertSame('Tue, Dec 22, 3:15 PM to 4:15 PM', $slots->describe('delivery', $chosen));

        $this->assertNull($slots->resolve('pickup', '2026-12-21', '10:15', $now));  // too soon
        $this->assertNull($slots->resolve('pickup', '2026-12-22', '15:10', $now));  // not on the 15-minute grid
        $this->assertNull($slots->resolve('pickup', '2026-12-22', '21:00', $now));  // closing time
        $this->assertNull($slots->resolve('pickup', '2027-01-15', '12:00', $now));  // beyond 7 days
    }
}
