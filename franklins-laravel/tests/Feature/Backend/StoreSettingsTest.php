<?php

namespace Tests\Feature\Backend;

use App\Enums\ProductStatus;
use App\Mail\OrderPlaced;
use App\Models\Option;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Orders\TaxCalculator;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreSettings;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Tax rate on the "Store Settings" card, order and enquiry email on the "Emails to the store" card (P388, P500). */
class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-22 17:10:00'); // Tuesday 11:10 AM in the store
        $this->seed(OptionSeeder::class);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    /** @param  array<string, mixed>  $values  by option key */
    private function save(array $values): TestResponse
    {
        return $this->putJson('/portal/settings/options', ['options' => collect($values)
            ->mapWithKeys(fn ($value, $key) => [Option::where('option_key', $key)->value('option_id') => $value])->all()]);
    }

    /** @param  array<string, string>  $values */
    private function saveEmails(array $values): TestResponse
    {
        return $this->from('/portal/emails/settings')->put('/portal/emails/settings/store', $values);
    }

    /** The settings as the next request reads them. */
    private function settings(): StoreSettings
    {
        request()->attributes->remove('store_options');
        request()->attributes->remove('store_details');

        return app(StoreSettings::class);
    }

    private function fillCart(): void
    {
        $family = ProductFamily::factory()->published()->create();
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => ProductStatus::Published]);
        PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => 100, 'pos_item_sale_price' => null, 'pos_item_qty_on_hand' => 9, 'pos_item_is_active' => true]);
        $this->postJson(route('cart.add'), ['product_item_id' => $item->getKey(), 'quantity' => 1])->assertOk();
    }

    private function signature(): string
    {
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->assertOk()->getContent(), $m);

        return $m[1];
    }

    private function checkout(?string $signature = null): TestResponse
    {
        return $this->post(route('checkout.store'), [
            'signature' => $signature ?? $this->signature(), 'mode' => 'pickup', 'pickup_when' => 'asap',
            'first_name' => 'Sam', 'last_name' => 'Hill', 'email' => 'sam@example.com', 'phone' => '615-555-0100',
            'dob_month' => '5', 'dob_day' => '1', 'dob_year' => '1990', 'id_confirm' => '1', 'payment' => 'cod',
        ]);
    }

    public function test_the_emails_are_on_the_email_settings_tab_only(): void
    {
        $this->get('/portal/storeback/setting')->assertOk()
            ->assertSeeInOrder(['Store Settings', 'Store Tax Rate', 'min="0" max="100" step="0.01"', 'value="9.75"', 'Delivery rules'], false)
            ->assertDontSeeText('Order Email')->assertDontSeeText('Enquiry Email');
        $this->get('/portal/settings')->assertOk()->assertDontSeeText('Order Email')->assertDontSeeText('Enquiry Email')->assertDontSeeText('events email');

        $this->saveEmails(['order_email' => 'orders@example.com', 'events_email' => 'events@example.com'])->assertRedirect('/portal/emails/settings')->assertSessionHasNoErrors();
        $this->settings();
        $this->get('/portal/emails/settings')->assertOk()
            ->assertSeeInOrder(['Emails to the store', 'Order Email', 'value="orders@example.com"', 'Events / Enquiry Email', 'value="events@example.com"'], false);

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->saveEmails(['order_email' => 'mine@example.com'])->assertForbidden();
        $this->assertSame('orders@example.com', $this->settings()->orderEmail());
    }

    public function test_without_saved_settings_the_defaults_count(): void
    {
        Option::whereIn('option_key', StoreSettings::KEYS)->delete();

        $this->assertNull($this->settings()->orderEmail());
        $this->assertSame('franklinswineandspirits@gmail.com', $this->settings()->eventsEmail());
        $this->assertSame(0.0975, $this->settings()->taxRate());
        $this->get('/portal/storeback/setting')->assertOk();
    }

    public function test_the_order_email_gets_new_orders_and_empty_means_none(): void
    {
        $this->fillCart();
        $this->checkout()->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
        Mail::assertSent(OrderPlaced::class, fn ($mail) => $mail->hasTo('sam@example.com'));
        Mail::assertNotSent(OrderPlaced::class, fn ($mail) => $mail->forStore);

        $this->saveEmails(['order_email' => 'orders@example.com'])->assertSessionHasNoErrors();
        $this->settings();
        $this->fillCart();
        $this->checkout()->assertSessionHasNoErrors();
        Mail::assertSent(OrderPlaced::class, fn ($mail) => $mail->forStore && $mail->hasTo('orders@example.com'));

        $this->saveEmails(['order_email' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->settings()->orderEmail());
    }

    public function test_the_enquiry_email_falls_back_to_the_store_email(): void
    {
        $this->saveEmails(['events_email' => 'events@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('events@example.com', $this->settings()->eventsEmail());

        $this->saveEmails(['events_email' => ''])->assertSessionHasNoErrors();
        $this->save(['store_email' => 'store@example.com'])->assertOk();
        $this->assertSame('store@example.com', $this->settings()->eventsEmail());
    }

    public function test_the_tax_rate_is_used_in_the_cart_and_on_new_orders(): void
    {
        $this->fillCart();
        $old = $this->signature();

        $this->save(['store_tax_rate' => '5'])->assertOk();
        $this->get(route('checkout'))->assertSee('$115.00'); // with the 10% tip chosen at first

        // A shopper who still sees the old tax has to look again first.
        $this->checkout($old)->assertRedirect(route('checkout'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::with('items')->sole();
        $this->assertSame(['5.00', '105.00', '0.0500'], [(string) $order->order_tax_total, (string) $order->order_total, (string) $order->items->sole()->order_item_tax_rate]);

        // Placed orders keep their rate.
        $this->save(['store_tax_rate' => '10'])->assertOk();
        $this->assertSame('105.00', (string) $order->fresh()->order_total);
    }

    /** @return array<string, array{0: mixed}> */
    public static function wrongRates(): array
    {
        return ['empty' => [''], 'spaces' => ['  '], 'null' => [null], 'text' => ['abc'], 'fraction' => ['0.0975'], 'with sign' => ['9.75%'],
            'below one' => ['0.5'], 'too high' => ['100.01'], 'negative' => ['-1'], 'three decimals' => ['9.755'], 'list' => [['5']]];
    }

    #[DataProvider('wrongRates')]
    public function test_a_wrong_tax_rate_is_refused_and_keeps_the_old_one(mixed $rate): void
    {
        $this->save(['store_tax_rate' => $rate])->assertUnprocessable();

        $this->assertSame(0.0975, $this->settings()->taxRate());
    }

    public function test_a_broken_tax_rate_in_the_database_never_becomes_zero(): void
    {
        foreach (['', null, 'abc', [], true, 0.0975, 101, -1] as $broken) {
            app(OptionService::class)->set('store_tax_rate', $broken);
            $this->assertSame(0.0975, $this->settings()->taxRate(), json_encode($broken));
            $this->assertSame('9.75%', app(TaxCalculator::class)->rateLabel());
            $this->save(['store_tax_rate' => ''])->assertUnprocessable();
        }
    }

    public function test_a_wrong_email_is_refused(): void
    {
        $this->saveEmails(['order_email' => 'orders'])->assertSessionHasErrors('order_email');
        $this->saveEmails(['events_email' => 'a@example.com, b@example.com'])->assertSessionHasErrors(['events_email' => 'Enter one valid email address.']);
    }

    public function test_the_update_takes_over_what_env_still_has(): void
    {
        $migration = require database_path('migrations/2026_12_23_140000_add_store_settings.php');
        $keys = ['STORE_ORDER_EMAIL' => 'orders@example.com', 'STORE_EVENTS_EMAIL' => '', 'STORE_TAX_RATE' => '0.0925'];
        $before = array_intersect_key($_SERVER, $keys);
        $beforeEnv = array_intersect_key($_ENV, $keys);

        try {
            foreach ($keys as $key => $value) {
                $_SERVER[$key] = $_ENV[$key] = $value;
            }
            $migration->down();
            $migration->up();
            $this->assertSame(['orders@example.com', '', 0.0925], array_map(app(OptionService::class)->get(...), [StoreSettings::ORDER_EMAIL, StoreSettings::EVENTS_EMAIL, StoreSettings::TAX_RATE]));

            // A second time, and with an empty rate: nothing saved is overwritten, and empty is not 0%.
            $_SERVER['STORE_TAX_RATE'] = $_ENV['STORE_TAX_RATE'] = '';
            $migration->up();
            $this->assertSame(0.0925, app(OptionService::class)->get('store_tax_rate'));
            $migration->down();
            $migration->up();
            $this->assertSame(9.75, app(OptionService::class)->get('store_tax_rate'));
        } finally {
            $_SERVER = $before + array_diff_key($_SERVER, $keys);
            $_ENV = $beforeEnv + array_diff_key($_ENV, $keys);
        }
    }
}
