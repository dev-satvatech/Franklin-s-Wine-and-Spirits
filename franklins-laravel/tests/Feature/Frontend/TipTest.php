<?php

namespace Tests\Feature\Frontend;

use App\Enums\CouponDiscountType;
use App\Enums\ProductStatus;
use App\Enums\ReportType;
use App\Mail\OrderPlaced;
use App\Models\Coupon;
use App\Models\Option;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Admin\OrderExport;
use App\Services\Admin\OrderFilters;
use App\Services\Admin\Reports\ReportFilters;
use App\Services\Admin\Reports\SalesReport;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\TipCalculator;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The Tip card on the checkout page (D117): from the choice to the saved order, its payment and the Admin Panel. */
class TipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-22 17:10:00'); // Tuesday 11:10 AM in the store
        $this->seed(OptionSeeder::class);
    }

    private function fillCart(float $price = 50): ProductItem
    {
        $family = ProductFamily::factory()->published()->create();
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => ProductStatus::Published]);
        PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => $price, 'pos_item_sale_price' => null, 'pos_item_qty_on_hand' => 9, 'pos_item_is_active' => true]);
        $this->postJson(route('cart.add'), ['product_item_id' => $item->getKey(), 'quantity' => 1])->assertOk();

        return $item;
    }

    private function signature(): string
    {
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->assertOk()->getContent(), $m);

        return $m[1];
    }

    /** @param  array<string, mixed>  $fields */
    private function checkout(array $fields = []): TestResponse
    {
        return $this->from(route('checkout'))->post(route('checkout.store'), $fields + [
            'signature' => $fields['signature'] ?? $this->signature(), 'mode' => 'pickup', 'pickup_when' => 'asap',
            'first_name' => 'Sam', 'last_name' => 'Hill', 'email' => 'sam@example.com', 'phone' => '615-555-0100',
            'dob_month' => '5', 'dob_day' => '1', 'dob_year' => '1990', 'id_confirm' => '1', 'payment' => 'cod',
        ]);
    }

    private function switchTips(bool $on): void
    {
        app(OptionService::class)->set(StoreSettings::TIPS, $on);
        app(StoreDetails::class)->forget();
    }

    /** Subtotal $50.00, tax $4.88. */
    private function assertOrder(string $tip, ?int $percent, string $total): Order
    {
        $order = Order::with('payments')->sole();
        $this->assertSame([$tip, $percent, $total, $total], [$order->order_tip_amount, $order->order_tip_percent, $order->order_total, $order->payments->sole()->payment_amount]);

        return $order;
    }

    public function test_the_card_is_before_the_notes_with_ten_percent_chosen_and_counted(): void
    {
        $this->fillCart();

        $this->get(route('checkout'))->assertOk()
            ->assertSeeInOrder(['id="step-pay-title"', 'id="step-tip"', 'value="10" checked', 'value="15"', 'value="18"', 'value="20"', 'value="custom"', 'id="step-notes"', '>6</span>'], false)
            ->assertDontSee('No tip')
            ->assertSeeInOrder(['Your order', 'Tax (9.75%)', '$4.88', 'Tip', '$5.00', 'Total', '$59.88']);
        $this->get(route('cart'))->assertOk()->assertSee('$54.88')->assertDontSee('$59.88');
    }

    public function test_a_guest_order_keeps_the_percentage_and_the_amount(): void
    {
        $this->fillCart();
        $this->checkout(['tip' => '18'])->assertSessionHasNoErrors();

        $order = $this->assertOrder('9.00', 18, '63.88');
        $this->assertSame('4.88', $order->order_tax_total); // the tip is not taxed
        $this->get(route('order.confirmation', $order->order_number))->assertOk()->assertSeeInOrder(['Tip (18%)', '$9.00', 'Total', '$63.88']);
        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $mail) => $mail->assertSeeInOrderInHtml(['Tip (18%)', '$9.00', 'Total', '$63.88']) !== null);

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSeeInOrder(['Tax (9.75%)', 'Tip (18%)', '$9.00', 'Total', '$63.88']);
        $sales = app(SalesReport::class)->export(ReportFilters::fromQuery(ReportType::Sales, ['period' => 'today']))->totals;
        $this->assertSame([5000, 488, 900, 6388], [$sales['net'], $sales['tax'], $sales['tips'], $sales['total']]);
        $row = array_combine(OrderExport::HEADINGS, iterator_to_array(app(OrderExport::class)->rows(OrderFilters::fromQuery([])), false)[0]);
        $this->assertSame(['4.88', '9.00', '63.88'], [$row['Tax'], $row['Tip'], $row['Total']]);
    }

    public function test_a_signed_in_customer_gives_a_custom_tip(): void
    {
        $this->actingAs($user = User::factory()->create());
        $this->fillCart();
        $this->checkout(['tip' => 'custom', 'tip_custom' => '$7.25'])->assertSessionHasNoErrors();

        $order = $this->assertOrder('7.25', null, '62.13');
        $this->assertSame($user->getKey(), $order->user_id);
        $this->get(route('account.orders.show', $order->order_number))->assertOk()->assertSeeInOrder(['Tip', '$7.25', 'Total', '$62.13']);
    }

    public function test_a_custom_tip_of_zero_and_a_form_without_a_choice_add_nothing(): void
    {
        $this->fillCart();
        $this->checkout(['tip' => 'custom', 'tip_custom' => '0'])->assertSessionHasNoErrors();
        $order = $this->assertOrder('0.00', null, '54.88');
        $this->get(route('order.confirmation', $order->order_number))->assertOk()->assertDontSee('<dt>Tip', false);
        $order->payments()->delete();
        $order->items()->delete();
        $order->delete();

        $this->fillCart();
        $this->checkout()->assertSessionHasNoErrors();
        $this->assertOrder('0.00', null, '54.88');
    }

    #[DataProvider('badTips')]
    public function test_a_tip_that_cannot_be_used_is_refused(mixed $tip, mixed $custom, string $field): void
    {
        $this->fillCart();
        $this->checkout(['tip' => $tip, 'tip_custom' => $custom])->assertRedirect(route('checkout'))->assertSessionHasErrors($field);
        $this->assertSame(0, Order::count());
        $this->get(route('checkout'))->assertOk();
    }

    public static function badTips(): array
    {
        return [
            'negative' => ['custom', '-5', 'tip_custom'], 'empty' => ['custom', '', 'tip_custom'],
            'text' => ['custom', 'ten', 'tip_custom'], 'three decimals' => ['custom', '1.005', 'tip_custom'], 'exponent' => ['custom', '1e2', 'tip_custom'],
            'above the limit' => ['custom', '500.01', 'tip_custom'], 'a list' => ['custom', ['5'], 'tip_custom'],
            'the removed choice' => ['none', null, 'tip'], 'unknown percentage' => ['99', null, 'tip'], 'negative percentage' => ['-10', null, 'tip'], 'list of choices' => [['10'], null, 'tip'],
        ];
    }

    public function test_a_percentage_counts_on_the_items_before_codes_and_delivery(): void
    {
        $this->fillCart();
        Coupon::factory()->create(['coupon_code' => 'TAKE10', 'coupon_discount_type' => CouponDiscountType::Percentage, 'coupon_amount' => 10]);
        $this->postJson(route('cart.promo.apply'), ['code' => 'TAKE10'])->assertOk();
        $this->checkout(['tip' => '10', 'mode' => 'delivery', 'delivery_when' => 'asap', 'street' => '1 Main St', 'city' => 'Lebanon', 'zip' => '37087'])->assertSessionHasNoErrors();

        // 50.00 - 5.00 + 5.00 delivery + 4.39 tax + 5.00 tip
        $order = $this->assertOrder('5.00', 10, '59.39');
        $this->assertSame(['5.00', '5.00', '4.39'], [$order->order_discount_total, $order->order_delivery_fee, $order->order_tax_total]);
    }

    public function test_percentages_are_rounded_half_up_to_the_cent(): void
    {
        $this->assertSame([10 => 1, 15 => 1, 18 => 1, 20 => 1], app(TipCalculator::class)->amounts(5));
        $this->assertSame([10 => 1000, 15 => 1500, 18 => 1800, 20 => 2000], app(TipCalculator::class)->amounts(9999));
    }

    public function test_the_store_settings_switch_hides_the_card_and_ignores_a_tip(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->fillCart();
        $old = $this->signature();
        $this->get('/portal/storeback/setting')->assertOk()->assertSeeInOrder(['Store Settings', 'Tips at Checkout', 'Delivery rules']);
        $this->putJson('/portal/settings/options', ['options' => [Option::where('option_key', StoreSettings::TIPS)->value('option_id') => '0']])->assertOk();
        app(StoreDetails::class)->forget();

        $this->get(route('checkout'))->assertOk()->assertDontSee('data-tip-choice', false)->assertDontSee('<dt>Tip', false)->assertSee('$54.88')->assertSee('>5</span>Order notes', false);

        // A page that still shows the tip: the shopper looks at the new total first.
        $this->checkout(['tip' => '10', 'signature' => $old])->assertRedirect(route('checkout'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        $this->checkout(['tip' => 'custom', 'tip_custom' => '-5'])->assertSessionHasNoErrors();
        $this->assertOrder('0.00', null, '54.88');

        $this->switchTips(true);
        $this->fillCart();
        $this->get(route('checkout'))->assertOk()->assertSee('data-tip-choice', false);
    }

    public function test_editing_the_items_keeps_the_tip(): void
    {
        $this->fillCart();
        $this->checkout(['tip' => '10'])->assertSessionHasNoErrors();
        $order = $this->assertOrder('5.00', 10, '59.88');

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $form = [
            'version' => OrderEditor::version($order), 'items' => [$order->items()->value('order_item_id') => 2], 'fulfilment' => 'pickup',
            'first_name' => 'Sam', 'last_name' => 'Hill', 'email' => 'sam@example.com', 'phone' => '615-555-0100', 'pickup_slot' => 'asap', 'delivery_slot' => 'asap', 'billing_same' => '1',
        ];
        $this->putJson(route('admin.orders.edit.update', $order), $form)->assertOk();

        $order = $this->assertOrder('5.00', 10, '114.75'); // 100.00 + 9.75 + 5.00
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('<dt>Tip</dt><dd>$5.00</dd>', false);
    }
}
