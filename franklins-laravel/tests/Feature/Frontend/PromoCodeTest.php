<?php

namespace Tests\Feature\Frontend;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Promo codes in the cart (owner request 2026-12-21): apply and remove, the coupon rules, the discount
 * maths (tax after the discount, delivery thresholds before it) and the copy kept on the order.
 */
class PromoCodeTest extends TestCase
{
    use RefreshDatabase;

    private Department $spirits;

    private Department $wine;

    private int $gtin = 80432400432;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['store.tax.rate' => 0.0975, 'store.order_email' => null]);
        $this->spirits = Department::factory()->create(['department_slug' => 'spirits', 'department_name' => 'Spirits']);
        $this->wine = Department::factory()->create(['department_slug' => 'wine', 'department_name' => 'Wine']);
    }

    private function item(string $name, float $price, ?Department $department = null): ProductItem
    {
        $family = ProductFamily::factory()->published()->create([
            'department_id' => ($department ?? $this->spirits)->department_id,
            'category_id' => null,
            'brand_id' => null,
            'product_family_name' => $name,
            'product_family_slug' => Str::slug($name),
        ]);
        $item = ProductItem::factory()->create([
            'product_family_id' => $family->product_family_id,
            'product_item_status' => ProductStatus::Published,
            'product_item_volume' => 750,
            'product_item_volume_unit' => 'ml',
            'product_item_gtin' => '00'.$this->gtin++,
        ]);
        PosItem::factory()->create([
            'product_item_id' => $item->product_item_id,
            'pos_item_price' => $price,
            'pos_item_qty_on_hand' => 20,
            'pos_item_is_active' => true,
        ]);

        return $item;
    }

    private function add(ProductItem $item, int $quantity = 1): void
    {
        $this->postJson(route('cart.add'), ['product_item_id' => $item->product_item_id, 'quantity' => $quantity])->assertOk();
    }

    private function coupon(array $values = []): Coupon
    {
        return Coupon::factory()->create(array_merge(['coupon_code' => 'SAVE10'], $values));
    }

    private function apply(string $code)
    {
        return $this->postJson(route('cart.promo.apply'), ['code' => $code]);
    }

    private function summary(string $mode = 'pickup'): CartSummary
    {
        return app(CartService::class)->summary(Cart::firstOrFail(), $mode);
    }

    private function checkout(array $overrides = [])
    {
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->assertOk()->getContent(), $m);

        return $this->post(route('checkout.store'), array_merge([
            'signature' => $m[1],
            'first_name' => 'Sam',
            'last_name' => 'Rivera',
            'email' => 'sam@example.com',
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

    // Applying and removing ------------------------------------------------------------------------------

    public function test_cart_page_shows_the_promo_box(): void
    {
        $this->add($this->item('Buffalo Trace', 29.99));

        $this->get(route('cart'))->assertOk()
            ->assertSee('Add a promo code')
            ->assertSee('action="'.route('cart.promo.apply').'"', false)
            ->assertSee('name="code"', false);
    }

    public function test_empty_unknown_inactive_and_expired_codes_are_refused(): void
    {
        $this->add($this->item('Buffalo Trace', 29.99));
        $this->coupon(['coupon_code' => 'OFFNOW', 'coupon_status' => CouponStatus::Inactive]);
        $this->coupon(['coupon_code' => 'OLD', 'coupon_expiry_date' => now()->subDay()->toDateString()]);
        $this->coupon(['coupon_code' => 'GONE', 'coupon_status' => CouponStatus::Expired]);

        $this->apply('  ')->assertStatus(422)->assertJson(['ok' => false, 'message' => 'Enter a promo code.']);
        foreach (['NOPE', 'OFFNOW', 'OLD', 'GONE'] as $code) {
            $this->apply($code)->assertStatus(422)
                ->assertJson(['message' => 'We couldn’t find that code. Check the spelling, or it may have expired.'])
                ->assertJsonPath('html', fn ($html) => str_contains($html, 'aria-invalid="true"') && str_contains($html, 'value="'.$code.'"'));
        }
        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }

    public function test_a_code_needs_items_in_the_cart(): void
    {
        $this->coupon();

        $this->apply('SAVE10')->assertStatus(422)->assertJson(['message' => 'Add something to your cart before using a promo code.']);
    }

    public function test_a_percentage_code_is_applied_case_insensitively_and_tax_is_on_the_discounted_price(): void
    {
        $this->add($this->item('Buffalo Trace', 29.99), 2); // 59.98
        $this->coupon();

        $this->apply(' save10 ')->assertOk()
            ->assertJson(['ok' => true, 'message' => 'Promo code SAVE10 applied: 10% off.'])
            ->assertJsonPath('cart.discount.cents', 600)
            ->assertJsonPath('cart.coupon.code', 'SAVE10');

        $s = $this->summary();
        $this->assertSame(5998, $s->subtotalCents);
        $this->assertSame(600, $s->discountCents);
        $this->assertSame(526, $s->taxCents);          // 53.98 × 9.75% = 5.263
        $this->assertSame(5998 - 600 + 526, $s->totalCents);

        $this->get(route('cart'))->assertSee('Promo <span data-discount-code>(SAVE10)</span>', false)->assertSee('−$6.00')
            ->assertSee('10% off applied.')->assertSee('Remove');
    }

    public function test_only_one_code_at_a_time_and_it_can_be_removed(): void
    {
        $this->add($this->item('Buffalo Trace', 29.99));
        $this->coupon();
        $this->coupon(['coupon_code' => 'OTHER']);

        $this->apply('SAVE10')->assertOk();
        $this->apply('OTHER')->assertStatus(422)->assertJson(['message' => 'Remove SAVE10 to use a different code.']);

        $this->deleteJson(route('cart.promo.remove'))->assertOk()->assertJson(['message' => 'Promo code removed.']);
        $this->assertNull(Cart::firstOrFail()->coupon_id);
        $this->assertSame(0, $this->summary()->discountCents);
    }

    public function test_without_javascript_the_forms_redirect_with_the_message(): void
    {
        $this->add($this->item('Buffalo Trace', 29.99));
        $this->coupon();

        $this->from(route('cart'))->post(route('cart.promo.apply'), ['code' => 'NOPE'])
            ->assertRedirect(route('cart'));
        $this->get(route('cart'))->assertSee('We couldn’t find that code.', false)->assertSee('value="NOPE"', false)
            ->assertSee('aria-invalid="true"', false);

        $this->post(route('cart.promo.apply'), ['code' => 'SAVE10'])->assertRedirect(route('cart'))
            ->assertSessionHas('status', 'Promo code SAVE10 applied: 10% off.');
        $this->delete(route('cart.promo.remove'))->assertRedirect(route('cart'));
        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }

    // Coupon rules ---------------------------------------------------------------------------------------

    public function test_a_fixed_code_is_shared_across_lines_and_never_more_than_the_items(): void
    {
        $this->add($this->item('Big', 30.00));
        $this->add($this->item('Small', 10.00));
        $this->coupon(['coupon_code' => 'FIVE', 'coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => 5]);
        $this->apply('FIVE')->assertOk()->assertJson(['message' => 'Promo code FIVE applied: $5.00 off.']);

        $lines = collect($this->summary()->lines)->keyBy('name');
        $this->assertSame(375, $lines['Big']->discountCents);
        $this->assertSame(125, $lines['Small']->discountCents);
        $this->assertSame(500, $this->summary()->discountCents);

        Coupon::where('coupon_code', 'FIVE')->update(['coupon_amount' => 100]);
        $this->assertSame(4000, $this->summary()->discountCents);
        $this->assertSame(0, $this->summary()->taxCents);
    }

    public function test_minimum_spend_is_checked_on_apply_and_the_code_stays_with_a_note_when_the_cart_drops_below_it(): void
    {
        $item = $this->item('Buffalo Trace', 30.00);
        $this->add($item);
        $this->coupon(['coupon_code' => 'MIN50', 'coupon_minimum_spend' => 50]);

        $this->apply('MIN50')->assertStatus(422)->assertJson(['message' => 'This code needs an order of $50.00 or more. Add $20.00 more.']);

        $this->add($item); // 60.00
        $this->apply('MIN50')->assertOk();
        $this->assertSame(600, $this->summary()->discountCents);

        $line = Cart::firstOrFail()->items()->firstOrFail();
        $this->patchJson(route('cart.update', $line->cart_item_id), ['quantity' => 1])->assertOk();
        $s = $this->summary();
        $this->assertSame('MIN50', $s->couponCode);
        $this->assertSame(0, $s->discountCents);
        $this->assertSame('This code needs an order of $50.00 or more. Add $20.00 more.', $s->couponProblem);
        $this->assertTrue($s->canCheckOut());
    }

    public function test_maximum_spend(): void
    {
        $this->add($this->item('Buffalo Trace', 30.00), 2);
        $this->coupon(['coupon_maximum_spend' => 50]);

        $this->apply('SAVE10')->assertStatus(422)->assertJson(['message' => 'This code is for orders of $50.00 or less.']);
    }

    public function test_product_and_department_lists_and_exclusions(): void
    {
        $whiskey = $this->item('Whiskey', 40.00);
        $red = $this->item('Red', 20.00, $this->wine);
        $white = $this->item('White', 10.00, $this->wine);
        $this->add($whiskey);
        $this->add($red);
        $this->add($white);

        // Listed product OR listed department.
        $this->coupon(['coupon_code' => 'PICK', 'coupon_products' => (string) $red->product_item_id, 'coupon_product_type' => 'spirits']);
        $this->apply('PICK')->assertOk();
        $lines = collect($this->summary()->lines)->keyBy('name');
        $this->assertSame([400, 200, 0], [$lines['Whiskey']->discountCents, $lines['Red']->discountCents, $lines['White']->discountCents]);
        $this->deleteJson(route('cart.promo.remove'));

        // Exclusions win.
        $this->coupon(['coupon_code' => 'NOWINE', 'coupon_exclude_product_type' => 'wine', 'coupon_exclude_products' => (string) $whiskey->product_item_id]);
        $this->apply('NOWINE')->assertStatus(422)->assertJson(['message' => 'This code doesn’t apply to the items in your cart.']);
    }

    public function test_usage_limit_per_product_caps_the_discounted_quantity(): void
    {
        $this->add($this->item('Buffalo Trace', 20.00), 5);
        $this->coupon(['coupon_usage_limit_product' => 2]);
        $this->apply('SAVE10')->assertOk();

        $this->assertSame(400, $this->summary()->discountCents); // 10% of 2 × $20
    }

    public function test_free_delivery_code_waives_the_fee_but_thresholds_use_the_subtotal_before_discounts(): void
    {
        $this->add($this->item('Buffalo Trace', 45.00));
        $this->coupon(['coupon_code' => 'SHIPFREE', 'coupon_amount' => 0, 'coupon_allow_free_delivery' => true]);
        $this->apply('SHIPFREE')->assertOk()->assertJson(['message' => 'Promo code SHIPFREE applied: Free delivery.']);

        $s = $this->summary('delivery');
        $this->assertSame(0, $s->deliveryFeeCents);
        $this->assertTrue($s->freeDeliveryByCoupon);
        $this->assertSame(0, $s->discountCents);

        // A big discount never takes the order under the $40 delivery minimum.
        $this->deleteJson(route('cart.promo.remove'));
        $this->coupon(['coupon_code' => 'HALF', 'coupon_amount' => 50]);
        $this->apply('HALF')->assertOk();
        $s = $this->summary('delivery');
        $this->assertSame(2250, $s->discountCents);
        $this->assertSame([], $s->blockers);
        $this->assertSame(500, $s->deliveryFeeCents);
    }

    public function test_used_up_codes_are_refused(): void
    {
        $this->add($this->item('Buffalo Trace', 30.00));
        $this->coupon(['coupon_usage_limit' => 3, 'coupon_used' => 3]);

        $this->apply('SAVE10')->assertStatus(422)->assertJson(['message' => 'This code has reached its limit and can’t be used any more.']);
    }

    // Orders ---------------------------------------------------------------------------------------------

    public function test_the_order_keeps_the_discount_and_a_copy_of_the_code_and_counts_the_use(): void
    {
        $this->add($this->item('Buffalo Trace', 29.99), 2);
        $coupon = $this->coupon(['coupon_description' => 'Ten percent']);
        $this->apply('SAVE10')->assertOk();

        $this->get(route('checkout'))->assertSee('Promo <span data-discount-code>(SAVE10)</span>', false);
        $this->checkout()->assertRedirect();

        $order = Order::with('appliedCoupons', 'items', 'payments')->firstOrFail();
        $this->assertSame('59.98', $order->order_subtotal);
        $this->assertSame('6.00', $order->order_discount_total);
        $this->assertSame('5.26', $order->order_tax_total);
        $this->assertSame('59.24', $order->order_total);
        $this->assertSame('59.24', $order->payments->first()->payment_amount);
        $this->assertSame('5.26', $order->items->first()->order_item_tax_amount);

        $applied = $order->appliedCoupons->first();
        $this->assertSame('SAVE10', $applied->order_applied_coupon_code);
        $this->assertSame('6.00', $applied->order_applied_coupon_discount_amount);
        $this->assertSame('Ten percent', $applied->order_applied_coupon_description);
        $this->assertSame('6.00', $applied->order_applied_coupon_snapshot['lines'][0]['discount']);
        $this->assertSame(1, $coupon->fresh()->coupon_used);
        $this->assertNull(Cart::firstOrFail()->coupon_id);

        $this->get(route('order.confirmation', $order->order_number))->assertOk()->assertSee('(SAVE10)', false)->assertSee('−$6.00');
    }

    public function test_once_per_customer_counts_a_guests_earlier_orders_by_email(): void
    {
        $item = $this->item('Buffalo Trace', 30.00);
        $this->coupon(['coupon_usage_per_user' => 1]);

        $this->add($item);
        $this->apply('SAVE10')->assertOk();
        $this->checkout()->assertRedirect();

        $this->add($item);
        $this->apply('SAVE10')->assertOk(); // a guest isn't known until checkout
        $this->checkout(['email' => 'SAM@example.com'])->assertRedirect(route('checkout'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'You’ve already used this code'));
        $this->assertSame(1, Order::count());
    }

    public function test_once_per_customer_for_a_signed_in_customer(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = $this->item('Buffalo Trace', 30.00);
        $this->coupon(['coupon_usage_per_user' => 1]);

        $this->add($item);
        $this->apply('SAVE10')->assertOk();
        $this->checkout(['email' => $user->email])->assertRedirect();

        $this->add($item);
        $this->apply('SAVE10')->assertStatus(422)->assertJson(['message' => 'You’ve already used this code as many times as it allows.']);
    }

    public function test_a_code_switched_off_after_the_checkout_page_loaded_stops_the_order(): void
    {
        $this->add($this->item('Buffalo Trace', 30.00));
        $coupon = $this->coupon();
        $this->apply('SAVE10')->assertOk();

        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->getContent(), $m);
        $coupon->update(['coupon_status' => CouponStatus::Inactive]);

        $this->checkout(['signature' => $m[1]])->assertRedirect(route('checkout'))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Your promo code SAVE10 can\'t be used on this order.'));
        $this->assertSame(0, Order::count());
    }

    public function test_a_guest_code_moves_to_the_account_cart_on_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'Correct-horse-9']);
        Cart::create(['user_id' => $user->id]);
        $this->add($this->item('Buffalo Trace', 30.00));
        $this->coupon();
        $this->apply('SAVE10')->assertOk();

        app(CartService::class)->mergeGuestCart($user);

        $this->assertNotNull(Cart::where('user_id', $user->id)->firstOrFail()->coupon_id);
    }
}
