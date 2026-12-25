<?php

namespace Tests\Feature\Backend;

use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\Option;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreHours;
use App\Services\Settings\StoreSettings;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Times are stored in UTC and shown in the display time zone from the Store Settings card (P389, P390). */
class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OptionSeeder::class);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function save(mixed $zone): TestResponse
    {
        $response = $this->putJson('/portal/settings/options', ['options' => [Option::where('option_key', 'store_timezone')->value('option_id') => $zone]]);
        $this->forgetRequest();

        return $response;
    }

    /** Each request reads the settings once; a test that asks a service directly has to start over. */
    private function forgetRequest(): void
    {
        request()->attributes->remove('store_options');
    }

    public function test_the_defaults_are_chicago_for_display_and_utc_for_storage(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('+00:00', config('database.connections.mysql.timezone'));
        $this->assertSame('+00:00', config('database.connections.mariadb.timezone'));

        Option::where('option_key', 'store_timezone')->delete();
        $this->assertSame('America/Chicago', StoreSettings::timezone());

        foreach (['', 'Chicago', null, ['UTC'], 5] as $broken) {
            app(OptionService::class)->set('store_timezone', $broken);
            $this->forgetRequest();
            $this->assertSame('America/Chicago', StoreSettings::timezone(), json_encode($broken));
        }
    }

    public function test_the_card_has_a_list_of_zones_and_shows_utc_as_fixed(): void
    {
        $this->get('/portal/storeback/setting')->assertOk()
            ->assertSeeInOrder(['Store Settings', 'Display Timezone', '<option value="America/Chicago" selected>', 'Database Storage Timezone', 'value="UTC" readonly'], false);
    }

    public function test_only_real_time_zones_are_saved(): void
    {
        foreach (['', null, 'Mars/Base', '+05:00', ['UTC']] as $wrong) {
            $this->save($wrong)->assertUnprocessable();
        }
        $this->save('America/New_York')->assertOk();

        $this->assertSame('America/New_York', StoreSettings::timezone());
    }

    public function test_dates_are_stored_in_utc_and_shown_in_the_chosen_zone(): void
    {
        $this->travelTo('2026-12-24 03:30:00'); // UTC
        $order = Order::factory()->create(['order_placed_at' => now()]);

        $this->get("/portal/orders/{$order->order_number}")->assertOk()->assertSee('Dec 23, 2026 at 9:30 PM');
        $this->save('America/New_York')->assertOk();
        $this->get("/portal/orders/{$order->order_number}")->assertOk()->assertSee('Dec 23, 2026 at 10:30 PM');

        $this->assertSame('2026-12-24 03:30:00', DB::table('orders')->value('order_placed_at'));
        // Summer time is one hour later in the same zone.
        $order->update(['order_placed_at' => '2026-07-01 03:30:00']);
        $this->save('America/Chicago')->assertOk();
        $this->get("/portal/orders/{$order->order_number}")->assertSee('Jun 30, 2026 at 10:30 PM');
    }

    public function test_a_chosen_pickup_time_is_a_time_in_the_display_zone(): void
    {
        $this->travelTo('2026-12-23 16:00:00'); // 10 AM in Chicago
        $this->assertSame('2026-12-24 21:00:00', app(FulfilmentSlots::class)->resolve('pickup', '2026-12-24', '15:00')->utc()->toDateTimeString());

        $this->save('America/New_York')->assertOk();
        $this->assertSame('2026-12-24 20:00:00', app(FulfilmentSlots::class)->resolve('pickup', '2026-12-24', '15:00')->utc()->toDateTimeString());
        $this->assertSame('America/New_York', app(StoreHours::class)->timezone());
    }

    public function test_a_coupon_works_until_the_end_of_its_last_day_in_the_store(): void
    {
        $coupon = Coupon::factory()->create(['coupon_expiry_date' => '2026-12-23', 'coupon_status' => CouponStatus::Active, 'coupon_amount' => 5, 'coupon_usage_limit' => 0]);

        $this->travelTo('2026-12-24 05:59:00'); // 11:59 PM on the 23rd in the store
        $this->assertFalse($coupon->isExpired());
        $this->assertSame(1, Coupon::available()->count());

        $this->travelTo('2026-12-24 06:00:00');
        $this->assertTrue($coupon->isExpired());
        $this->assertSame(0, Coupon::available()->count());
    }

    public function test_someone_turns_21_when_the_day_starts_in_the_store(): void
    {
        auth('admin')->logout();
        $data = ['first_name' => 'Sam', 'last_name' => 'Hill', 'email' => 'sam@example.com', 'dob_month' => '12', 'dob_day' => '24', 'dob_year' => '2005',
            'password' => 'Lebanon-Road-3961', 'password_confirmation' => 'Lebanon-Road-3961'];

        $this->travelTo('2026-12-24 05:59:00');
        $this->postJson('/register', $data)->assertJsonValidationErrors('dob_month');
        $this->travelTo('2026-12-24 06:00:00');
        $this->postJson('/register', $data)->assertCreated();
        $this->assertSame('2005-12-24', User::where('email', 'sam@example.com')->sole()->user_dob->toDateString());
    }
}
