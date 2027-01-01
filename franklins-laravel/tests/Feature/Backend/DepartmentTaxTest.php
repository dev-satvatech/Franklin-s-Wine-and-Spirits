<?php

namespace Tests\Feature\Backend;

use App\Enums\CouponDiscountType;
use App\Enums\ProductStatus;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\TaxCalculator;
use App\Services\Settings\OptionService;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A department's own tax rate, and the store tax rate without one (P544, D107). */
class DepartmentTaxTest extends TestCase
{
    use RefreshDatabase;

    private Department $wine;

    private Department $beer;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-22 17:10:00'); // Tuesday 11:10 AM in the store
        $this->wine = Department::factory()->create(['department_slug' => 'wine', 'department_name' => 'Wine', 'tax' => 7]);
        $this->beer = Department::factory()->create(['department_slug' => 'beer', 'department_name' => 'Beer']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function product(string $name, Department $department, float $price = 100): ProductItem
    {
        $family = ProductFamily::factory()->published()->create(['product_family_name' => $name, 'department_id' => $department->getKey(), 'category_id' => null]);
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => ProductStatus::Published]);
        PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => $price, 'pos_item_sale_price' => null, 'pos_item_qty_on_hand' => 9, 'pos_item_is_active' => true]);

        return $item;
    }

    private function add(ProductItem $item): void
    {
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

    /** @param  array<int, int>  $items */
    private function edit(Order $order, array $items, string $method = 'putJson', string $route = 'admin.orders.edit.update'): TestResponse
    {
        $order = $order->fresh();

        return $this->{$method}(route($route, $order), [
            'version' => OrderEditor::version($order), 'items' => $items, 'fulfilment' => 'pickup', 'first_name' => 'Sam', 'last_name' => 'Hill',
            'email' => $order->order_email, 'phone' => $order->order_phone, 'pickup_slot' => 'asap', 'delivery_slot' => 'asap', 'billing_same' => '1',
        ]);
    }

    /** @param  array<string, mixed>  $changes */
    private function saveWine(array $changes): TestResponse
    {
        return $this->putJson("/portal/departments/{$this->wine->getKey()}", $changes + ['department_name' => 'Wine', 'department_slug' => 'wine', 'department_sort_order' => 5, 'department_is_active' => 1]);
    }

    public function test_the_department_rate_comes_first_and_the_store_rate_fills_the_gaps(): void
    {
        $tax = app(TaxCalculator::class);

        $this->assertSame(0.07, $tax->rateFor($this->wine->fresh()));
        $this->assertSame(0.0975, $tax->rateFor($this->beer->fresh()));
        $this->assertSame(0.0975, $tax->rateFor(null));

        // 0 is a rate somebody chose, not "unset".
        $this->wine->update(['tax' => 0]);
        $this->assertSame(0.0, $tax->rateFor($this->wine->fresh()));

        // A broken value in the database never becomes a wrong tax.
        foreach ([0.07, 101, -1] as $broken) {
            DB::table('departments')->where('department_id', $this->wine->getKey())->update(['tax' => $broken]);
            $this->assertSame(0.0975, $tax->rateFor($this->wine->fresh()));
        }
    }

    public function test_cart_checkout_and_order_use_the_rate_of_each_line(): void
    {
        $this->add($this->product('House Red', $this->wine));
        $this->add($this->product('Lager', $this->beer));

        $summary = app(CartService::class)->summary();
        $this->assertSame([700, 975], array_map(fn ($l) => $l->taxCents, $summary->lines));
        $this->assertSame([1675, 21675], [$summary->taxCents, $summary->totalCents]);
        $this->get(route('cart'))->assertOk()->assertSeeText('Tax (mixed rates)')->assertSeeText('Tax $7.00 (7%)')->assertSeeText('Tax $9.75 (9.75%)');
        $this->get(route('checkout'))->assertOk()->assertSeeText('Tax (mixed rates)')->assertSeeText('Tax $7.00 (7%)')->assertSeeText('$236.75'); // with the 10% tip chosen at first

        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::with('items')->sole();
        $this->assertSame(['16.75', '216.75'], [$order->order_tax_total, $order->order_total]);
        $this->assertSame(['0.0700', '0.0975'], $order->items->pluck('order_item_tax_rate')->all());
        $this->assertSame(['7.00', '9.75'], $order->items->pluck('order_item_tax_amount')->all());
        $this->get(route('order.confirmation', $order->order_number))->assertOk()->assertSeeText('Tax (mixed rates)')->assertSeeText('Tax $7.00 (7%)');
    }

    public function test_one_rate_in_the_cart_is_shown_as_before(): void
    {
        $this->add($this->product('House Red', $this->wine));

        $this->get(route('cart'))->assertOk()->assertSeeText('Tax (7%)')->assertSeeText('7% tax is added to each item')->assertDontSeeText('mixed rates')->assertDontSeeText('$7.00 (7%)');
    }

    public function test_an_untaxed_department_shows_zero_and_not_the_store_rate(): void
    {
        $this->wine->update(['tax' => 0]);
        $this->add($this->product('House Red', $this->wine));
        $this->get(route('cart'))->assertSeeText('Tax (0%)');

        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(['0.00', '100.00'], [$order->order_tax_total, $order->order_total]);
        $this->get(route('order.confirmation', $order->order_number))->assertOk()->assertSeeText('Tax (0%)');
    }

    public function test_a_promo_code_keeps_each_lines_rate(): void
    {
        $this->add($this->product('House Red', $this->wine));
        $this->add($this->product('Lager', $this->beer));
        $coupon = Coupon::factory()->create(['coupon_discount_type' => CouponDiscountType::Percentage, 'coupon_amount' => 10])->refresh();

        // 10% off both: 7% and 9.75% of $90.00.
        $summary = app(CartService::class)->summary(coupon: $coupon);
        $this->assertSame([630, 878], array_map(fn ($l) => $l->taxCents, $summary->lines));
    }

    public function test_a_shopper_who_still_sees_the_old_department_rate_looks_again_first(): void
    {
        $this->add($this->product('House Red', $this->wine));
        $this->add($this->product('Lager', $this->beer));
        $old = $this->signature();

        $this->wine->update(['tax' => 5]); // still "mixed rates"
        $this->checkout($old)->assertRedirect(route('checkout'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_an_edited_order_gets_todays_department_rate(): void
    {
        $this->add($red = $this->product('House Red', $this->wine));
        $this->add($this->product('Lager', $this->beer));
        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::with('items')->sole();
        [$wine, $beer] = $order->items->modelKeys();

        $this->wine->update(['tax' => 0]);
        $this->edit($order, [$wine => 1, $beer => 1])->assertOk();
        $this->assertSame('16.75', $order->fresh()->order_tax_total); // the items are the same, so nothing is worked out again

        $this->edit($order, [$wine => 2, $beer => 1])->assertOk();
        $this->assertSame(['9.75', '309.75'], [$order->fresh()->order_tax_total, $order->fresh()->order_total]);

        // From no tax back to a rate, with the product deleted: the department it was sold in counts.
        $this->wine->update(['tax' => 5]);
        $family = $red->family;
        $red->delete();
        $family->delete();
        $this->assertStringContainsString('Tax (5%)', json_encode($this->edit($order, [$wine => 1], 'postJson', 'admin.orders.edit.preview')->assertOk()->json()));
        $this->edit($order, [$wine => 1])->assertOk();
        $this->assertSame(['5.00', '105.00'], [$order->fresh()->order_tax_total, $order->fresh()->order_total]);
    }

    public function test_admins_set_change_and_clear_a_department_rate(): void
    {
        $url = "/portal/departments/{$this->wine->getKey()}";
        $this->get($url)->assertOk()->assertSee('name="tax" type="number" value="7"', false)->assertSee('min="0" max="100" step="0.01"', false)->assertSeeText('Department rate: 7%.');

        $this->assertStringContainsString('Department rate: 5.5%.', $this->saveWine(['tax' => '5.5'])->assertOk()->json('parts.tax'));
        $this->assertSame('5.50', $this->wine->fresh()->tax);

        $this->assertStringContainsString('Using the store tax rate: 9.75%.', $this->saveWine(['tax' => ''])->assertOk()->json('parts.tax'));
        $this->assertNull($this->wine->fresh()->tax);

        $this->saveWine(['tax' => '100'])->assertOk();
        $this->assertSame('100.00', $this->wine->fresh()->tax);

        $this->saveWine(['tax' => '0'])->assertOk();
        $this->assertSame('0.00', $this->wine->fresh()->tax);
        $this->get($url)->assertSee('name="tax" type="number" value="0"', false)->assertSeeText('Department rate: 0%.');

        $this->post('/portal/departments', ['department_name' => 'Cider', 'department_sort_order' => 5, 'department_is_active' => 1, 'tax' => '8.25'])->assertSessionHasNoErrors();
        $this->assertSame('8.25', Department::where('department_slug', 'cider')->sole()->tax);
    }

    public function test_the_field_shows_the_store_rate_that_counts_when_it_is_empty(): void
    {
        $url = "/portal/departments/{$this->beer->getKey()}";
        $this->get($url)->assertOk()->assertSee('placeholder="9.75 (store tax rate)"', false)->assertSeeText('If left empty, the default store tax rate (9.75%) will be used. 0 means its products are not taxed.');

        app(OptionService::class)->set('store_tax_rate', 9);
        request()->attributes->remove('store_options');
        $this->get($url)->assertSee('placeholder="9 (store tax rate)"', false)->assertSeeText('the default store tax rate (9%) will be used');
        $this->get('/portal/departments/create')->assertOk()->assertSee('placeholder="9 (store tax rate)"', false);
    }

    public function test_the_list_shows_which_departments_use_the_store_rate(): void
    {
        $this->get('/portal/departments?sort=name')->assertOk()->assertSeeTextInOrder(['Beer', '9.75%', 'Store default', 'Wine', '7%', 'Department rate']);

        app(OptionService::class)->set('store_tax_rate', 9);
        request()->attributes->remove('store_options');
        $this->get('/portal/departments?sort=name')->assertOk()->assertSeeTextInOrder(['Beer', '9%', 'Store default', 'Wine', '7%', 'Department rate']);
    }

    /** @return array<string, array{0: mixed}> */
    public static function wrongRates(): array
    {
        return ['text' => ['abc'], 'fraction' => ['0.07'], 'too high' => ['100.01'], 'with sign' => ['7%'], 'negative' => ['-1'], 'three decimals' => ['9.755'], 'list' => [['5']]];
    }

    #[DataProvider('wrongRates')]
    public function test_a_wrong_rate_is_refused_and_keeps_the_old_one(mixed $rate): void
    {
        $this->saveWine(['tax' => $rate])->assertUnprocessable()->assertJsonValidationErrors('tax');
        $this->assertSame('7.00', $this->wine->fresh()->tax);
    }

    public function test_only_those_who_change_the_store_rate_can_change_a_department_rate(): void
    {
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->get("/portal/departments/{$this->wine->getKey()}")->assertOk()->assertSeeText('Only people who can change the store tax rate can change it.');
        $this->saveWine(['department_name' => 'Wines', 'tax' => '1'])->assertOk();
        $this->assertSame(['Wines', '7.00'], [$this->wine->fresh()->department_name, $this->wine->fresh()->tax]);
    }

    public function test_the_update_turns_fractions_into_percentages_once(): void
    {
        $migration = require database_path('migrations/2027_01_01_110000_store_tax_rates_as_percentages.php');
        $options = app(OptionService::class);
        $rates = fn () => [$options->get('store_tax_rate'), (float) $this->wine->fresh()->getRawOriginal('tax'), $this->beer->fresh()->tax];
        $options->set('store_tax_rate', 9.75);

        $migration->down();
        $this->assertSame([0.0975, 0.07, null], $rates());
        $migration->up();
        $this->assertSame([9.75, 7.0, null], $rates());

        // Somebody already saved percentages, or no tax.
        $options->set('store_tax_rate', 0);
        $migration->up();
        $this->assertSame([0, 7.0, null], $rates());
    }

    public function test_the_store_settings_card_explains_the_rules(): void
    {
        $this->seed(OptionSeeder::class);

        $this->get('/portal/storeback/setting')->assertOk()->assertSeeTextInOrder(['Store Settings', 'How tax is calculated', 'department each product is assigned to', 'that rate is used first', 'the store tax rate below is used', 'Store Tax Rate', 'Delivery rules']);
    }
}
