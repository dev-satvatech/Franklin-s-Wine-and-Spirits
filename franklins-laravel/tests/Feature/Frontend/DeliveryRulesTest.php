<?php

namespace Tests\Feature\Frontend;

use App\Enums\ProductStatus;
use App\Models\Option;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\OptionService;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The "Delivery rules" card on the Storeback Setting page, and that the shop follows it (P338). */
class DeliveryRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-22 17:10:00'); // Tuesday 11:10 AM in the store; delivery 9:30 AM to 9:00 PM
        $this->seed(OptionSeeder::class);
    }

    private function rule(string $key, mixed $value): void
    {
        app(OptionService::class)->set($key, $value);
        // In the shop each request reads the rules once; here one request object can serve several steps.
        request()->attributes->remove('store_options');
    }

    private function save(string $key, mixed $value): TestResponse
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        return $this->putJson('/portal/settings/options', ['options' => [$this->id($key) => $value]]);
    }

    private function id(string $key): int
    {
        return Option::where('option_key', $key)->value('option_id');
    }

    /** @param  float  $price  one bottle in the cart, for delivery */
    private function fillCart(float $price): void
    {
        $family = ProductFamily::factory()->published()->create(['product_family_name' => 'House Red']);
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => ProductStatus::Published]);
        PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => $price, 'pos_item_sale_price' => null, 'pos_item_qty_on_hand' => 9, 'pos_item_is_active' => true]);
        $this->postJson(route('cart.add'), ['product_item_id' => $item->getKey(), 'quantity' => 1])->assertOk();
    }

    private function signature(): string
    {
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->assertOk()->getContent(), $m);

        return $m[1];
    }

    private function checkout(array $changes = []): TestResponse
    {
        return $this->post(route('checkout.store'), $changes + [
            'signature' => $changes['signature'] ?? $this->signature(),
            'first_name' => 'Sam', 'last_name' => 'Rivera', 'email' => 'sam@example.com', 'phone' => '615 555 0142',
            'mode' => 'delivery', 'delivery_when' => 'asap', 'street' => '12 Main St', 'city' => 'Lebanon', 'zip' => '37087',
            'dob_month' => '04', 'dob_day' => '12', 'dob_year' => '1990', 'id_confirm' => '1', 'payment' => 'cod',
        ]);
    }

    public function test_the_card_shows_the_rules_that_applied_until_now(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        $this->get('/portal/storeback/setting')->assertOk()
            ->assertSeeInOrder(['Delivery rules', 'Towns', 'Delivery fee ($)', 'Free delivery from ($)', 'Minimum order ($)', 'Delivered within', 'Length of a delivery time', 'Days to choose from'])
            ->assertSee("Lebanon\nMount Juliet\nGallatin", false);
        $this->assertSame(DeliveryRules::defaults(), app(OptionService::class)->many(DeliveryRules::KEYS));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function wrongValues(): array
    {
        return [
            'no towns' => ['delivery_towns', " \n "],
            'same town twice' => ['delivery_towns', "Lebanon\nlebanon"],
            'negative fee' => ['delivery_fee', '-1'],
            'three decimals' => ['delivery_fee', '4.999'],
            'half a minute' => ['delivery_lead_minutes', '60.5'],
            'no length' => ['delivery_window_minutes', '0'],
            'no days' => ['delivery_days_ahead', '0'],
            'too many days' => ['delivery_days_ahead', '61'],
        ];
    }

    #[DataProvider('wrongValues')]
    public function test_values_the_shop_can_not_work_with_are_refused(string $key, string $value): void
    {
        $this->save($key, $value)->assertJsonValidationErrors(['options.'.$this->id($key)]);

        $this->assertSame(DeliveryRules::defaults()[$key], app(OptionService::class)->get($key));
    }

    public function test_a_missing_or_broken_rule_falls_back_to_the_config(): void
    {
        $this->rule('delivery_fee', 'free!');
        $this->rule('delivery_window_minutes', 0);
        $this->rule('delivery_towns', 'Lebanon');
        app(OptionService::class)->delete('delivery_minimum');

        $rules = app(DeliveryRules::class);
        $this->assertSame([500, 60, 4000], [$rules->feeCents(), $rules->windowMinutes(), $rules->minimumCents()]);
        $this->assertSame(['Lebanon', 'Mount Juliet', 'Gallatin'], $rules->towns());
    }

    public function test_the_order_is_priced_with_the_saved_fee_and_keeps_its_promised_time(): void
    {
        $this->rule('delivery_fee', 7.5);
        $this->rule('delivery_lead_minutes', 90);
        $this->fillCart(50);

        $this->checkout()->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame('7.50', $order->order_delivery_fee);
        $this->assertSame(90, $order->order_delivery_minutes);

        // A later change is for new orders only.
        $this->rule('delivery_lead_minutes', 30);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('within 90 minutes of order')->assertSee('11:10 – 12:40 PM');
    }

    public function test_free_delivery_and_the_minimum_follow_the_rules(): void
    {
        $this->fillCart(30);
        $this->checkout();
        $this->assertSame(0, Order::count(), 'below the $40 minimum');

        $this->rule('delivery_minimum', 0);
        $this->rule('delivery_free_over', 25);
        $this->checkout()->assertSessionHasNoErrors();

        $this->assertSame('0.00', Order::sole()->order_delivery_fee);
    }

    public function test_a_fee_changed_during_checkout_is_shown_before_the_order_is_placed(): void
    {
        $this->fillCart(50);
        $signature = $this->signature();
        $this->rule('delivery_fee', 9);

        $this->checkout(['signature' => $signature]);
        $this->assertSame(0, Order::count());

        $this->checkout()->assertSessionHasNoErrors();
        $this->assertSame('9.00', Order::sole()->order_delivery_fee);
    }

    public function test_only_the_saved_towns_can_be_chosen(): void
    {
        $this->rule('delivery_towns', ['Lebanon', 'Hendersonville']);
        $this->fillCart(50);

        $this->checkout(['city' => 'Gallatin'])->assertSessionHasErrors(['city' => 'Choose Lebanon or Hendersonville.']);
        $this->checkout(['city' => 'Hendersonville'])->assertSessionHasNoErrors();
        $this->assertSame('Hendersonville', Order::sole()->shippingAddress()->order_address_city);
    }

    public function test_times_follow_the_length_lead_time_and_days(): void
    {
        $this->rule('delivery_window_minutes', 120);
        $this->rule('delivery_lead_minutes', 180);
        $this->rule('delivery_days_ahead', 2);

        $days = app(FulfilmentSlots::class)->days('delivery');

        $this->assertSame(['2026-12-22', '2026-12-23'], array_column($days, 'value'));
        // 11:10 AM and three hours, on the next half hour; the last one ends by 9:00 PM.
        $this->assertSame(['2:30 PM to 4:30 PM', '4:30 PM to 6:30 PM', '6:30 PM to 8:30 PM'], array_column($days[0]['times'], 'label'));
        $this->assertCount(2, app(FulfilmentSlots::class)->days('pickup'));
    }

    public function test_a_chosen_time_keeps_its_length(): void
    {
        $order = Order::factory()->delivery()->create(['order_scheduled_for' => '2026-12-23 21:00:00', 'order_delivery_minutes' => 60, 'order_placed_at' => now()]);
        $this->rule('delivery_window_minutes', 120);
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('3:00 – 4:00 PM');
    }

    public function test_every_page_names_the_saved_rules(): void
    {
        $this->rule('delivery_towns', ['Lebanon', 'O\'Fallon </script>']);
        $this->rule('delivery_fee', 6.5);
        $this->rule('delivery_free_over', 80);
        $this->rule('delivery_minimum', 0);
        $this->rule('delivery_lead_minutes', 120);

        $home = $this->get('/')->assertOk()->assertSee('Within 2 hours to Lebanon and O\'Fallon </script>. $6.50, free over $80.')->getContent();
        $this->assertStringNotContainsString('Fallon </script>', $home);
        $this->fillCart(50);
        $this->get(route('cart'))->assertSee('Within 2 hours · $6.50, free over $80')->assertDontSee('minimum for delivery');
        $this->get(route('checkout'))->assertSee('Choose Lebanon or O\'Fallon')->assertSee('$6.50, free over $80');
        $this->get('/register')->assertSee('or delivered within 2 hours')->assertDontSee('Gallatin');

        $this->rule('delivery_fee', 0);
        $this->get(route('cart'))->assertSee('Within 2 hours · Free');
    }

    public function test_the_migration_adds_the_rules_to_a_database_in_use_and_keeps_changed_ones(): void
    {
        DB::table('options')->whereIn('option_key', array_diff(DeliveryRules::KEYS, ['delivery_fee']))->delete();
        $this->rule('delivery_fee', 8.0);
        $migration = require database_path('migrations/2026_12_23_090000_add_delivery_rules.php');
        DB::getSchemaBuilder()->table('orders', fn ($table) => $table->dropColumn('order_delivery_minutes'));

        $migration->up();

        $this->assertSame(['delivery_fee' => 8.0] + DeliveryRules::defaults(), ['delivery_fee' => app(OptionService::class)->get('delivery_fee')] + app(OptionService::class)->many(DeliveryRules::KEYS));
    }
}
