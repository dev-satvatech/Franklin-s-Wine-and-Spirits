<?php

namespace Tests\Feature\Frontend;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Mail\OrderPlaced;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Department;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Orders\TaxCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 10: the database cart, 9.75% itemised tax (D049) and cash-on-delivery checkout (D048).
 */
class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Department $spirits;

    private int $gtin = 80432400432;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['store.tax.rate' => 9.75, 'store.order_email' => null]);
        $this->spirits = Department::factory()->create(['department_slug' => 'spirits', 'department_name' => 'Spirits']);
    }

    /** A published product with one size sold through one BottlePOS record. */
    private function item(string $name, float $price, int $qty = 20, ?float $sale = null, array $family = []): ProductItem
    {
        $model = ProductFamily::factory()->published()->create(array_merge([
            'department_id' => $this->spirits->department_id,
            'category_id' => null,
            'brand_id' => null,
            'product_family_name' => $name,
            'product_family_slug' => Str::slug($name),
        ], $family));

        $item = ProductItem::factory()->create([
            'product_family_id' => $model->product_family_id,
            'product_item_status' => ProductStatus::Published,
            'product_item_volume' => 750,
            'product_item_volume_unit' => 'ml',
            'product_item_gtin' => '00'.$this->gtin++,
        ]);

        PosItem::factory()->create([
            'product_item_id' => $item->product_item_id,
            'pos_item_price' => $price,
            'pos_item_sale_price' => $sale,
            'pos_item_qty_on_hand' => $qty,
            'pos_item_is_active' => true,
        ]);

        return $item;
    }

    private function add(ProductItem $item, int $quantity = 1)
    {
        return $this->postJson(route('cart.add'), ['product_item_id' => $item->product_item_id, 'quantity' => $quantity]);
    }

    private function line(): CartItem
    {
        return CartItem::query()->firstOrFail();
    }

    /** The signature the checkout page hands to the form. */
    private function signature(): string
    {
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->assertOk()->getContent(), $m);

        return $m[1];
    }

    private function checkout(array $overrides = [])
    {
        return $this->post(route('checkout.store'), array_merge([
            'signature' => $this->signature(),
            'first_name' => 'Sam',
            'last_name' => 'Rivera',
            'email' => 'Sam@Example.com',
            'phone' => '615 555 0142',
            'mode' => 'pickup',
            'pickup_when' => 'asap',
            'dob_month' => '04',
            'dob_day' => '12',
            'dob_year' => '1990',
            'id_confirm' => '1',
            'payment' => 'cod',
        ], $overrides));
    }

    // Cart ---------------------------------------------------------------------------------------------

    public function test_adding_to_the_cart_returns_the_new_count(): void
    {
        $item = $this->item('Buffalo Trace', 29.99);

        $this->add($item, 2)->assertOk()->assertJson(['message' => 'Buffalo Trace added to your cart', 'count' => 2]);
        $this->add($item)->assertOk()->assertJson(['count' => 3]);

        $this->assertSame(1, CartItem::count());
        $this->assertSame(3, $this->line()->cart_item_quantity);
        $this->get(route('cart'))->assertOk()->assertSee('Buffalo Trace')->assertSee('$89.97');
    }

    public function test_quantity_is_capped_by_the_store_limit_and_by_stock(): void
    {
        $plenty = $this->item('Plenty', 10, qty: 50);
        $few = $this->item('Few', 10, qty: 3);

        $this->add($plenty, 12)->assertOk();
        $this->add($plenty, 5)->assertOk()->assertJson(['message' => 'You can order up to 12 of Plenty. Your cart has 12.']);
        $this->add($few, 8)->assertOk()->assertJson(['count' => 15]);

        $this->assertSame([12, 3], CartItem::orderBy('cart_item_id')->pluck('cart_item_quantity')->all());
    }

    public function test_sold_out_draft_and_unlisted_items_cannot_be_added(): void
    {
        $soldOut = $this->item('Sold Out', 10, qty: 0);
        $draft = $this->item('Draft', 10);
        $draft->update(['product_item_status' => ProductStatus::Draft]);
        $noPos = ProductItem::factory()->create(['product_family_id' => $draft->product_family_id, 'product_item_status' => ProductStatus::Published]);

        $this->add($soldOut)->assertStatus(422)->assertJson(['message' => 'Sold Out is sold out.']);
        $this->add($draft)->assertStatus(422);
        $this->add($noPos)->assertStatus(422);
        $this->assertSame(0, CartItem::count());
    }

    public function test_add_without_javascript_redirects_back_with_a_message(): void
    {
        $item = $this->item('Maker\'s Mark', 31.99);

        $this->from(route('home'))->post(route('cart.add'), ['product_item_id' => $item->product_item_id])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Maker\'s Mark added to your cart');
    }

    public function test_quantity_can_be_changed_and_the_line_removed(): void
    {
        $item = $this->item('Woodford Reserve', 39.99, qty: 5);
        $this->add($item);
        $line = $this->line();

        $this->patch(route('cart.update', $line->cart_item_id), ['quantity' => 4])->assertRedirect(route('cart'));
        $this->assertSame(4, $line->fresh()->cart_item_quantity);

        $this->patch(route('cart.update', $line->cart_item_id), ['quantity' => 9])->assertSessionHas('status', 'Only 5 can be ordered. Your cart has 5.');
        $this->assertSame(5, $line->fresh()->cart_item_quantity);

        $this->delete(route('cart.remove', $line->cart_item_id))->assertRedirect(route('cart'));
        $this->assertSame(0, CartItem::count());
    }

    public function test_another_shoppers_cart_line_cannot_be_changed(): void
    {
        $item = $this->item('Elijah Craig', 32.99);
        $other = Cart::create(['cart_session_id' => Str::random(40)]);
        $line = $other->items()->create(['pos_item_id' => $item->posItems()->value('pos_item_id'), 'cart_item_quantity' => 1]);

        $this->patch(route('cart.update', $line->cart_item_id), ['quantity' => 3])->assertNotFound();
        $this->delete(route('cart.remove', $line->cart_item_id))->assertNotFound();
        $this->assertSame(1, $line->fresh()->cart_item_quantity);
    }

    public function test_guest_cart_is_merged_into_the_account_cart_on_login(): void
    {
        $user = User::factory()->create();
        $a = $this->item('Product A', 10);
        $b = $this->item('Product B', 20);

        $account = Cart::create(['user_id' => $user->getKey()]);
        $account->items()->create(['pos_item_id' => $a->posItems()->value('pos_item_id'), 'cart_item_quantity' => 2]);

        $this->add($a, 3);
        $this->add($b, 1);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertSame(1, Cart::count());
        $this->assertSame(
            [$a->posItems()->value('pos_item_id') => 5, $b->posItems()->value('pos_item_id') => 1],
            $account->items()->pluck('cart_item_quantity', 'pos_item_id')->all(),
        );
    }

    public function test_header_badge_shows_the_cart_count(): void
    {
        $this->add($this->item('Badge', 10), 4);

        $this->get(route('home'))->assertOk()->assertSee('data-cart-count>4<', false);
    }

    // Tax and totals -----------------------------------------------------------------------------------

    public function test_tax_is_worked_out_per_line_and_rounded_half_up(): void
    {
        $tax = app(TaxCalculator::class);

        $this->assertSame('9.75%', $tax->rateLabel());
        $this->assertSame(292, $tax->lineTax(2999, 0.0975));   // 2.924025
        $this->assertSame(1, $tax->lineTax(10, 0.0975));       // 0.975
        $this->assertSame(5, $tax->lineTax(50, 0.0975));       // 4.875
        $this->assertSame(0, $tax->lineTax(2999, 0.0));
        $this->assertSame(0, $tax->deliveryFeeTax(500));
    }

    public function test_order_tax_is_the_sum_of_the_line_taxes(): void
    {
        // 3 x 3.33 = 9.99 -> 0.974025 -> 0.97; 1 x 3.33 -> 0.324675 -> 0.32. Sum 1.29.
        // Taxing the 13.32 subtotal at once would give 1.30, so this proves the per-line method.
        $this->add($this->item('Mini A', 3.33), 3);
        $this->add($this->item('Mini B', 3.33), 1);

        $summary = app(CartService::class)->summary();
        $this->assertSame(1332, $summary->subtotalCents);
        $this->assertSame([97, 32], array_map(fn ($l) => $l->taxCents, $summary->lines));
        $this->assertSame(129, $summary->taxCents);
        $this->assertSame(1461, $summary->totalCents);
    }

    public function test_sale_price_is_used_when_lower(): void
    {
        $this->add($this->item('On Sale', 40, sale: 35), 1);

        $summary = app(CartService::class)->summary();
        $this->assertSame(3500, $summary->subtotalCents);
        $this->assertSame(341, $summary->taxCents);   // 3.4125
    }

    public function test_exempt_categories_and_departments_are_not_taxed(): void
    {
        $parent = Category::factory()->create(['department_id' => $this->spirits->department_id, 'category_slug' => 'mixers']);
        $child = Category::factory()->childOf($parent)->create(['category_slug' => 'tonic']);
        $this->add($this->item('Tonic', 10, family: ['category_id' => $child->category_id]), 1);
        $this->add($this->item('Gin', 20), 1);

        config(['store.tax.exempt_categories' => ['mixers']]);
        $summary = app(CartService::class)->summary();
        $this->assertSame([0, 195], array_map(fn ($l) => $l->taxCents, $summary->lines));

        config(['store.tax.exempt_categories' => [], 'store.tax.exempt_departments' => ['spirits']]);
        $this->assertSame(0, app(CartService::class)->summary()->taxCents);
    }

    public function test_delivery_fee_minimum_and_free_delivery(): void
    {
        $item = $this->item('Delivery Test', 30);
        $this->add($item, 1);
        $carts = app(CartService::class);

        // $30: under the $40 minimum.
        $small = $carts->summary(null, 'delivery');
        $this->assertFalse($small->canCheckOut());
        $this->assertStringContainsString('Add $10.00 more, or choose pickup.', $small->blockers[0]);
        $this->assertTrue($carts->summary(null, 'pickup')->canCheckOut());

        // $60: $5 fee, not taxed. 60.00 + 5.00 + 5.85 = 70.85.
        $this->add($item, 1);
        $mid = $carts->summary(null, 'delivery');
        $this->assertTrue($mid->canCheckOut());
        $this->assertSame(500, $mid->deliveryFeeCents);
        $this->assertSame(585, $mid->taxCents);
        $this->assertSame(7085, $mid->totalCents);

        // $120: free delivery.
        $this->add($item, 2);
        $this->assertSame(0, $carts->summary(null, 'delivery')->deliveryFeeCents);
    }

    public function test_cart_page_runs_a_fixed_number_of_queries(): void
    {
        $this->add($this->item('Q1', 10), 1);
        $count = function () {
            app()->forgetScopedInstances(); // each request starts without them outside tests
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('cart'))->assertOk();

            return count(DB::getQueryLog());
        };
        $one = $count();

        foreach (['Q2', 'Q3', 'Q4', 'Q5'] as $name) {
            $this->add($this->item($name, 10), 1);
        }

        $this->assertSame($one, $count());
    }

    // Checkout -----------------------------------------------------------------------------------------

    public function test_checkout_with_items_shows_the_form_and_tax(): void
    {
        $this->add($this->item('Four Roses', 29.99), 1);

        $this->get(route('checkout'))->assertOk()
            ->assertViewIs('frontend.checkout.index')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('Tax (9.75%)')
            ->assertSee('$2.92')
            ->assertSee('$35.91') // with the 10% tip chosen at first
            ->assertSee('value="cod"', false);
    }

    public function test_a_pickup_cod_order_is_stored_with_items_tax_and_a_pending_payment(): void
    {
        $item = $this->item('Four Roses', 29.99, qty: 10);
        $this->add($item, 2);

        $response = $this->checkout();

        $order = Order::with('items', 'payments', 'addresses')->sole();
        $response->assertRedirect(route('order.confirmation', $order->order_number));

        $this->assertSame(100001, (int) $order->order_number);
        $this->assertSame(OrderStatus::Received, $order->order_status);
        $this->assertSame(Fulfilment::Pickup, $order->order_fulfilment);
        $this->assertNull($order->order_scheduled_for);
        $this->assertSame('sam@example.com', $order->order_email);
        $this->assertSame('(615) 555-0142', $order->order_phone);
        $this->assertSame('59.98', (string) $order->order_subtotal);
        $this->assertSame('5.85', (string) $order->order_tax_total);   // 5.84805
        $this->assertSame('0.00', (string) $order->order_delivery_fee);
        $this->assertSame('65.83', (string) $order->order_total);
        $this->assertNotNull($order->order_age_confirmed_at);
        $this->assertCount(0, $order->addresses);

        $line = $order->items->sole();
        $this->assertSame('Four Roses', $line->order_item_name);
        $this->assertSame('750ml', $line->order_item_size_label);
        $this->assertSame('0080432400432', $line->order_item_gtin);
        $this->assertSame(2, $line->order_item_quantity);
        $this->assertSame('29.99', (string) $line->order_item_unit_price);
        $this->assertSame('0.0975', (string) $line->order_item_tax_rate);
        $this->assertSame('5.85', (string) $line->order_item_tax_amount);

        $payment = $order->payments->sole();
        $this->assertSame(PaymentMethod::Cod, $payment->payment_method);
        $this->assertSame(PaymentStatus::Pending, $payment->payment_status);
        $this->assertSame('65.83', (string) $payment->payment_amount);

        // The cart is emptied; BottlePOS stock is not touched (read-only, D048).
        $this->assertSame(0, CartItem::count());
        $this->assertSame(10, $item->posItems()->value('pos_item_qty_on_hand'));

        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => $m->hasTo('sam@example.com') && ! $m->forStore);
        Mail::assertSentCount(1);

        $this->get(route('order.confirmation', $order->order_number))->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('#100001')
            ->assertSee('Not paid yet')
            ->assertSee('$65.83');
    }

    public function test_a_delivery_order_stores_the_address_and_untaxed_fee(): void
    {
        config(['store.order_email' => 'orders@example.com']);
        $this->add($this->item('Delivery Bottle', 25), 2);

        $this->checkout([
            'mode' => 'delivery',
            'delivery_when' => 'asap',
            'street' => '100 Main St',
            'apt' => 'Unit 2',
            'city' => 'Mount Juliet',
            'zip' => '37122',
            'instructions' => 'Ring the bell',
        ])->assertRedirect();

        $order = Order::with('addresses')->sole();
        $this->assertSame(Fulfilment::Delivery, $order->order_fulfilment);
        $this->assertSame('5.00', (string) $order->order_delivery_fee);
        $this->assertSame('4.88', (string) $order->order_tax_total);   // 4.875, fee not taxed
        $this->assertSame('59.88', (string) $order->order_total);

        $address = $order->addresses->sole();
        $this->assertSame('100 Main St', $address->order_address_line_1);
        $this->assertSame('Mount Juliet', $address->order_address_city);
        $this->assertSame('TN', $address->order_address_state);
        $this->assertSame('37122', $address->order_address_postal_code);

        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => $m->hasTo('orders@example.com') && $m->forStore);
        foreach (Mail::sent(OrderPlaced::class) as $mail) {
            $mail->assertSeeInOrderInHtml(['#100001', 'Delivery Bottle', 'Quantity: 2', '$25.00', '$50.00', '$5.00', '$4.88', '$59.88',
                'Delivery address', '100 Main St', 'Unit 2', 'Mount Juliet, TN 37122', 'Ring the bell', 'Billing address', 'sam@example.com', 'Not paid yet']);
        }
    }

    public function test_a_scheduled_time_must_be_one_of_the_offered_slots(): void
    {
        $this->add($this->item('Scheduled', 30), 1);

        $this->checkout(['pickup_when' => 'later', 'pickup_day' => '2020-01-01', 'pickup_time' => '03:00'])
            ->assertSessionHasErrors(['pickup_time' => 'Choose a day and time from the list.']);

        $slots = app(FulfilmentSlots::class)->days('pickup');
        $day = $slots[array_key_last($slots)];
        $this->checkout(['pickup_when' => 'later', 'pickup_day' => $day['value'], 'pickup_time' => $day['times'][0]['value']])
            ->assertRedirect();

        $this->assertNotNull(Order::sole()->order_scheduled_for);
    }

    public function test_checkout_validation(): void
    {
        $this->add($this->item('Validation', 30), 1);
        $young = now()->subYears(20);

        $this->checkout(['dob_year' => $young->format('Y'), 'dob_month' => $young->format('m'), 'dob_day' => $young->format('d')])
            ->assertSessionHasErrors(['dob_month' => 'You must be 21 or older to order.']);
        $this->checkout(['dob_month' => '02', 'dob_day' => '30'])->assertSessionHasErrors('dob_month');
        $this->checkout(['phone' => '555-0142'])->assertSessionHasErrors(['phone' => 'Enter a 10-digit phone number.']);
        $this->checkout(['id_confirm' => null])->assertSessionHasErrors('id_confirm');
        $this->checkout(['payment' => 'card'])->assertSessionHasErrors('payment');
        $this->checkout(['mode' => 'delivery', 'delivery_when' => 'asap', 'street' => '1 A St', 'city' => 'Nashville', 'zip' => '3712'])
            ->assertSessionHasErrors(['city', 'zip']);

        $this->assertSame(0, Order::count());
    }

    public function test_a_price_change_after_the_page_loaded_stops_the_order(): void
    {
        $item = $this->item('Price Change', 30);
        $this->add($item, 1);
        $signature = $this->signature();

        $item->posItems()->update(['pos_item_price' => 34]);

        $this->checkout(['signature' => $signature])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error', 'Prices or stock changed while you were checking out. Please check your order again below.');
        $this->assertSame(0, Order::count());

        // With the new signature it goes through at the new price.
        $this->checkout()->assertRedirect();
        $this->assertSame('34.00', (string) Order::sole()->order_subtotal);
    }

    public function test_stock_is_checked_again_before_the_order_is_placed(): void
    {
        $item = $this->item('Last Bottles', 30, qty: 3);
        $this->add($item, 3);
        $signature = $this->signature();

        $item->posItems()->update(['pos_item_qty_on_hand' => 1]);

        $this->checkout(['signature' => $signature])
            ->assertRedirect(route('cart'))
            ->assertSessionHas('error', 'Remove or change the items marked in your cart to check out.');
        $this->get(route('cart'))->assertSee('Only 1 left. Lower the quantity to check out.');

        $item->posItems()->update(['pos_item_qty_on_hand' => 0]);
        $this->get(route('cart'))->assertSee('This item just sold out. Remove it to check out.');
        $this->assertSame(0, Order::count());
    }

    public function test_delivery_under_the_minimum_is_refused_on_the_server(): void
    {
        $this->add($this->item('Small', 20), 1);

        $this->checkout(['mode' => 'delivery', 'delivery_when' => 'asap', 'street' => '1 A St', 'city' => 'Lebanon', 'zip' => '37087'])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_confirmation_is_only_shown_to_whoever_placed_the_order(): void
    {
        $this->add($this->item('Private', 30), 1);
        $this->checkout();
        $number = Order::sole()->order_number;

        $this->get(route('order.confirmation', $number))->assertOk()
            ->assertSee('class="site-header"', false)->assertSee('class="site-footer"', false)->assertSee('id="mobile-menu"', false);

        // A new browser session can't see it, nor can a signed-in stranger.
        $this->flushSession();
        $this->get(route('order.confirmation', $number))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('order.confirmation', $number))->assertNotFound();
    }

    public function test_a_signed_in_customer_owns_their_order(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->add($this->item('Mine', 30), 1);
        $this->checkout();

        $order = Order::sole();
        $this->assertSame($user->getKey(), $order->user_id);

        $this->flushSession();
        $this->actingAs($user)->get(route('order.confirmation', $order->order_number))->assertOk();
    }

    public function test_order_numbers_count_up(): void
    {
        Order::factory()->create(['order_number' => 100041]);
        $this->add($this->item('Next', 30), 1);
        $this->checkout();

        $this->assertSame(100042, (int) Order::latest('order_id')->value('order_number'));
    }
}
