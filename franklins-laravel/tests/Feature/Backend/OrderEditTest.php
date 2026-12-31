<?php

namespace Tests\Feature\Backend;

use App\Enums\AddressType;
use App\Enums\CouponDiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Coupons\CouponCalculator;
use App\Services\Orders\OrderEditor;
use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** "Edit order" on the Admin Panel's order page (P314). */
class OrderEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-22 20:30:00'); // Tuesday 2:30 PM in the store
        $this->actingAs(User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']), 'admin');
    }

    private function product(string $name, float $price, int $stock = 10, ProductStatus $status = ProductStatus::Published): PosItem
    {
        $family = ProductFamily::factory()->create(['product_family_name' => $name, 'product_family_status' => $status]);
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => $status]);

        return PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => $price, 'pos_item_qty_on_hand' => $stock]);
    }

    /** A pickup order for 2 × $25.00: subtotal 50.00, tax 4.88, total 54.88. */
    private function order(array $attributes = [], ?PosItem $pos = null, PaymentStatus $payment = PaymentStatus::Pending): Order
    {
        $pos ??= $this->product('House Red', 25);
        $order = Order::factory()->create($attributes + [
            'order_first_name' => 'Sam', 'order_last_name' => 'Hill', 'order_email' => 'sam@example.com', 'order_phone' => '+16155550104',
            'order_subtotal' => 50, 'order_tax_total' => 4.88, 'order_total' => 54.88,
        ]);
        $order->items()->create([
            'pos_item_id' => $pos->getKey(), 'product_item_id' => $pos->product_item_id, 'order_item_name' => 'House Red', 'order_item_unit_price' => 25,
            'order_item_regular_price' => 25, 'order_item_quantity' => 2, 'order_item_line_total' => 50, 'order_item_tax_rate' => 0.0975, 'order_item_tax_amount' => 4.88,
        ]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => $payment, 'payment_amount' => 54.88]);

        return $order->refresh();
    }

    /** The form as the page sends it when nothing was changed. */
    private function form(Order $order, array $changes = []): array
    {
        $order = $order->fresh();

        return $changes + [
            'version' => OrderEditor::version($order),
            'items' => $order->items->pluck('order_item_quantity', 'order_item_id')->all(),
            'fulfilment' => $order->order_fulfilment->value,
            'first_name' => $order->order_first_name, 'last_name' => $order->order_last_name,
            'email' => $order->order_email, 'phone' => $order->order_phone, 'notes' => $order->order_notes,
            'pickup_slot' => $order->order_scheduled_for ? 'keep' : 'asap', 'delivery_slot' => 'asap', 'billing_same' => '1',
        ];
    }

    private const ADDRESS = ['address_first_name' => 'Sam', 'address_last_name' => 'Hill', 'address_line_1' => '12 Main St', 'address_city' => 'Lebanon', 'address_postal_code' => '37087'];

    private function save(Order $order, array $changes = [])
    {
        return $this->putJson(route('admin.orders.edit.update', $order), $this->form($order, $changes));
    }

    public function test_only_new_and_preparing_orders_can_be_edited(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $order = $this->order(['order_status' => $status]);
            $allowed = in_array($status, [OrderStatus::Received, OrderStatus::BeingPacked], true);

            $this->assertSame($allowed, str_contains($this->get(route('admin.orders.show', $order))->assertOk()->getContent(), 'data-edit-start'), $status->value);
            $this->save($order, ['first_name' => 'Pat'])->assertStatus($allowed ? 200 : 422);
            $this->assertSame($allowed ? 'Pat' : 'Sam', $order->fresh()->order_first_name, $status->value);
            $this->assertSame($status, $order->fresh()->order_status);
        }
    }

    public function test_the_promised_delivery_time_changes_only_with_the_time_or_the_type(): void
    {
        $order = $this->order();
        $this->save($order, ['fulfilment' => 'delivery', 'delivery_slot' => '2026-12-23 15:30'] + self::ADDRESS)->assertOk();
        $this->assertSame(60, $order->fresh()->order_delivery_minutes);

        app(OptionService::class)->set('delivery_window_minutes', 120);
        $delivery = ['delivery_slot' => 'keep'] + self::ADDRESS;
        $this->save($order, ['first_name' => 'Pat'] + $delivery)->assertOk();
        $this->assertSame(60, $order->fresh()->order_delivery_minutes);

        $this->save($order, ['delivery_slot' => '2026-12-23 13:30'] + $delivery)->assertOk();
        $this->assertSame(120, $order->fresh()->order_delivery_minutes);

        $this->save($order, ['fulfilment' => 'pickup', 'pickup_slot' => 'asap'])->assertOk();
        $this->assertNull($order->fresh()->order_delivery_minutes);
    }

    public function test_changing_items_works_the_total_out_again_and_keeps_the_agreed_price(): void
    {
        Mail::fake();
        $red = $this->product('House Red', 25);
        $gin = $this->product('Dry Gin', 30.50);
        $order = $this->order(pos: $red);
        $red->update(['pos_item_price' => 99]); // today's price must not touch what the customer agreed to
        $item = $order->items->sole();

        $data = ['items' => [$item->getKey() => 3], 'new_items' => [$gin->product_item_id => 1]];
        // 3 × 25.00 + 30.50 = 105.50; tax 7.31 + 2.97 = 10.28; total 115.78
        $this->postJson(route('admin.orders.edit.preview', $order), ['fulfilment' => 'pickup'] + $data)->assertOk()
            ->assertJsonPath('difference', 'New total $115.78, $60.90 more to collect.');
        $this->assertSame('54.88', $order->fresh()->order_total);

        $response = $this->save($order, $data)->assertOk()->assertJsonPath('message', "Order #{$order->order_number} saved.")->assertJsonPath('details', ['Total: $54.88 to $115.78']);
        $this->assertStringContainsString('Dry Gin', $response->json('html'));
        $this->assertStringContainsString('Order edited by Morgan Reed', $response->json('html'));

        $order->refresh();
        $this->assertSame(['105.50', '0.00', '0.00', '10.28', '115.78'], [$order->order_subtotal, $order->order_discount_total, $order->order_delivery_fee, $order->order_tax_total, $order->order_total]);
        $this->assertSame('115.78', $order->payments()->sole()->payment_amount);
        $this->assertSame(['25.00', '30.50'], $order->items()->orderBy('order_item_id')->pluck('order_item_unit_price')->all());
        $this->assertSame($gin->pos_item_bottlepos_id, $order->items()->latest('order_item_id')->first()->order_item_bottlepos_id);
        $this->assertSame(['House Red: 2 to 3', 'Added 1 × Dry Gin', 'Total: $54.88 to $115.78'], $order->edits()->sole()->order_edit_changes);

        // Take one off again.
        $this->save($order, ['items' => [$order->items()->latest('order_item_id')->first()->getKey() => 1]])->assertOk();
        $this->assertSame('Dry Gin', $order->items()->sole()->order_item_name);
        $this->assertSame(10, $red->fresh()->pos_item_qty_on_hand); // BottlePOS stock is never written
        Mail::assertNothingOutgoing();
    }

    public function test_items_must_be_in_stock_and_an_order_keeps_at_least_one(): void
    {
        $red = $this->product('House Red', 25, stock: 1);
        $soldOut = $this->product('Rare Rye', 80, stock: 0);
        $hidden = $this->product('Hidden Rum', 20, status: ProductStatus::Draft);
        $order = $this->order(pos: $red);
        $id = $order->items->sole()->getKey();

        $cases = [
            [['items' => [$id => 3]], 'Only 1 of House Red in stock.'],
            [['new_items' => [$soldOut->product_item_id => 1]], 'Rare Rye is sold out.'],
            [['new_items' => [$hidden->product_item_id => 1]], 'A product you added is not available any more. Remove it and try again.'],
            [['new_items' => [$red->product_item_id => 1]], 'House Red is already on this order. Change its quantity instead.'],
            [['items' => []], 'An order needs at least one item. To drop everything, cancel the order instead.'],
        ];
        foreach ($cases as [$data, $message]) {
            $this->save($order, $data)->assertStatus(422)->assertJsonPath('message', $message);
        }
        $this->save($order, ['items' => [$id => 0]])->assertJsonValidationErrors(["items.{$id}"]);
        $this->assertSame(2, $order->items()->sole()->order_item_quantity);
        $this->assertSame(0, $order->edits()->count());

        // Lowering is fine even when less is in stock.
        $this->save($order, ['items' => [$id => 1]])->assertOk();
        $this->assertSame('27.44', $order->fresh()->order_total);
    }

    public function test_contact_details_time_and_notes_change_without_touching_the_total(): void
    {
        $order = $this->order(['order_total' => 99.99, 'order_scheduled_for' => '2026-12-23 21:00:00']);

        $this->save($order)->assertOk()->assertJsonPath('message', 'Nothing was changed.');
        $this->assertSame(0, $order->edits()->count());

        $this->save($order, ['first_name' => 'Alex', 'email' => 'ALEX@example.com', 'phone' => '615.555.0199', 'notes' => 'Call first', 'pickup_slot' => '2026-12-24 10:00'])->assertOk();

        $order->refresh();
        $this->assertSame(['Alex', 'alex@example.com', '(615) 555-0199', 'Call first', '99.99'], [$order->order_first_name, $order->order_email, $order->order_phone, $order->order_notes, $order->order_total]);
        $this->assertSame('2026-12-24 16:00:00', $order->order_scheduled_for->format('Y-m-d H:i:s'));
        $this->assertContains('Email: sam@example.com to alex@example.com', $order->edits()->sole()->order_edit_changes);

        $this->save($order, ['email' => 'nope', 'phone' => '123', 'first_name' => '', 'pickup_slot' => '2026-12-24 03:00'])
            ->assertJsonValidationErrors(['email', 'phone', 'first_name', 'pickup_slot']);
    }

    public function test_switching_between_pickup_and_delivery(): void
    {
        $order = $this->order();

        $this->save($order, ['fulfilment' => 'delivery'])->assertJsonValidationErrors(['address_line_1', 'address_city', 'address_postal_code']);
        $this->save($order, ['fulfilment' => 'delivery', 'address_city' => 'Nashville'] + self::ADDRESS)->assertJsonValidationErrors('address_city');
        $this->save($order, ['fulfilment' => 'delivery', 'address_delivery_instructions' => 'Side door'] + self::ADDRESS)->assertOk();

        $order->refresh()->load('addresses');
        $this->assertSame('delivery', $order->order_fulfilment->value);
        $this->assertSame(['5.00', '59.88'], [$order->order_delivery_fee, $order->order_total]);
        $this->assertSame(['12 Main St', 'TN', 'Side door'], [$order->shippingAddress()->order_address_line_1, $order->shippingAddress()->order_address_state, $order->shippingAddress()->order_address_delivery_instructions]);

        // The store's delivery minimum still counts.
        $this->save($order, ['items' => [$order->items->sole()->getKey() => 1]] + self::ADDRESS)
            ->assertStatus(422)->assertJsonPath('message', 'Delivery needs items for $40.00 or more. This order has $25.00.');

        $this->save($order, ['fulfilment' => 'pickup', 'pickup_slot' => 'asap'])->assertOk();
        $this->assertSame('54.88', $order->fresh()->order_total);
        $this->assertSame(0, $order->addresses()->count());
    }

    public function test_a_separate_billing_address_can_be_added_and_removed(): void
    {
        $order = $this->order();
        $billing = ['billing_same' => null, 'billing_first_name' => 'Pat', 'billing_last_name' => 'Hill', 'billing_line_1' => '9 Oak Ave', 'billing_city' => 'Nashville', 'billing_state' => 'TN'];

        $this->save($order, $billing)->assertJsonValidationErrors('billing_postal_code');
        $this->save($order, $billing + ['billing_postal_code' => '37201'])->assertOk();
        $this->assertFalse($order->fresh()->order_billing_same_as_shipping);
        $this->assertSame('9 Oak Ave', $order->addresses()->where('order_address_type', AddressType::Billing)->sole()->order_address_line_1);

        $this->save($order)->assertOk();
        $this->assertTrue($order->fresh()->order_billing_same_as_shipping);
        $this->assertSame(0, $order->addresses()->count());
    }

    public function test_promo_codes_are_worked_out_again_with_their_original_terms(): void
    {
        // 10% off orders of $40 or more, as it was when the order was placed. The code itself no longer exists.
        $order = $this->order(['order_discount_total' => 5, 'order_tax_total' => 4.39, 'order_total' => 49.39]);
        $order->appliedCoupons()->create(['order_applied_coupon_code' => 'TEN', 'order_applied_coupon_discount_type' => 1, 'order_applied_coupon_discount_value' => 10,
            'order_applied_coupon_free_delivery' => false, 'order_applied_coupon_discount_amount' => 5, 'order_applied_coupon_snapshot' => ['minimum_spend' => '40.00']]);
        $id = $order->items->sole()->getKey();

        $this->save($order, ['items' => [$id => 4]])->assertOk(); // 100 − 10 + 8.78
        $this->assertSame(['10.00', '8.78', '98.78'], [$order->fresh()->order_discount_total, $order->fresh()->order_tax_total, $order->fresh()->order_total]);
        $this->assertSame('10.00', $order->appliedCoupons()->sole()->order_applied_coupon_discount_amount);

        $this->save($order, ['items' => [$id => 1]])->assertOk()->assertJsonPath('details.0', 'Promo TEN no longer applies');
        $this->assertSame(['0.00', '27.44'], [$order->fresh()->order_discount_total, $order->fresh()->order_total]);
    }

    public function test_staff_can_add_an_existing_promo_code(): void
    {
        $order = $this->order();
        $ten = Coupon::factory()->create(['coupon_code' => 'TEN', 'coupon_amount' => 10]);
        Coupon::factory()->create(['coupon_code' => 'FIVE', 'coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => 5]);

        // 50 − 5 = 45, tax 4.39, total 49.39. Checking saves nothing.
        $this->postJson(route('admin.orders.edit.preview', $order), ['fulfilment' => 'pickup', 'items' => $this->form($order)['items'], 'new_coupons' => [' ten ']])->assertOk()
            ->assertJsonPath('coupons', [['code' => 'TEN', 'label' => '10% off']])->assertJsonPath('difference', 'New total $49.39, $5.49 less to collect.');
        $this->assertSame([0, 0], [$order->appliedCoupons()->count(), $ten->fresh()->coupon_used]);

        $this->save($order, ['new_coupons' => ['ten']])->assertOk()->assertJsonPath('details', ['Promo TEN added: 10% off', 'Total: $54.88 to $49.39']);
        $order->refresh();
        $this->assertSame(['5.00', '4.39', '49.39', '49.39'], [$order->order_discount_total, $order->order_tax_total, $order->order_total, $order->payments()->sole()->payment_amount]);
        $saved = $order->appliedCoupons()->sole();
        $this->assertSame([$ten->getKey(), '5.00', '10% off'], [$saved->coupon_id, $saved->order_applied_coupon_discount_amount, $saved->order_applied_coupon_snapshot['label']]);
        $this->assertSame(1, $ten->fresh()->coupon_used);

        // A second code works on what the first one left, as in the cart.
        $this->save($order, ['new_coupons' => ['TEN']])->assertStatus(422)->assertJsonPath('message', 'TEN is already applied.');
        $this->save($order, ['new_coupons' => ['FIVE']])->assertOk();
        $this->assertSame('10.00', $order->fresh()->order_discount_total);
        $this->assertSame(1, $ten->fresh()->coupon_used);
    }

    public function test_a_promo_code_follows_the_shops_rules(): void
    {
        $coupon = fn (string $code, array $also) => Coupon::factory()->create(['coupon_code' => $code] + $also);
        $coupon('OLD', ['coupon_expiry_date' => '2026-12-01']);
        $coupon('FULL', ['coupon_usage_limit' => 1, 'coupon_used' => 1]);
        $coupon('BIG', ['coupon_minimum_spend' => 80]);
        $coupon('ONCE', ['coupon_usage_per_user' => 1]);
        $coupon('SOLO', ['coupon_individual_use' => true]);
        $coupon('OTHER', []);
        $coupon('SHIP', ['coupon_amount' => 0, 'coupon_allow_free_delivery' => true]);

        $this->save($this->order(), ['new_coupons' => ['ONCE']])->assertOk(); // sam@example.com has now used it
        $order = $this->order();
        $cases = [
            [['NOPE'], CouponCalculator::NOT_FOUND],
            [['OLD'], 'OLD: '.CouponCalculator::NOT_FOUND],
            [['FULL'], 'FULL: This code has reached its limit and can’t be used any more.'],
            [['BIG'], 'BIG: This code needs an order of $80.00 or more. Add $30.00 more.'],
            [['ONCE'], 'ONCE: This customer has already used this code as many times as it allows.'],
            [['SOLO', 'OTHER'], 'SOLO can’t be combined with other codes. Remove it to use OTHER.'],
            [['OTHER', 'SOLO'], 'This code can’t be combined with other codes. Remove OTHER to use it.'],
            [['SHIP'], 'SHIP takes nothing off this order.'], // pickup has no delivery fee
        ];
        foreach ($cases as [$codes, $message]) {
            $this->save($order, ['new_coupons' => $codes])->assertStatus(422)->assertJsonPath('message', $message);
        }
        $this->assertSame(['54.88', 0], [$order->fresh()->order_total, $order->appliedCoupons()->count()]);

        // With delivery the free-delivery code counts: no 5.00 fee.
        $this->save($order, ['fulfilment' => 'delivery', 'new_coupons' => ['SHIP']] + self::ADDRESS)->assertOk();
        $this->assertSame(['0.00', '54.88'], [$order->fresh()->order_delivery_fee, $order->fresh()->order_total]);

        // A code saved with an order keeps its "no other codes" rule.
        $solo = $this->order();
        $this->save($solo, ['new_coupons' => ['SOLO']])->assertOk();
        $this->save($solo, ['new_coupons' => ['OTHER']])->assertStatus(422)->assertJsonPath('message', 'SOLO can’t be combined with other codes. Remove it to use OTHER.');

        $paid = $this->order(payment: PaymentStatus::Paid);
        $this->save($paid, ['new_coupons' => ['OTHER']])->assertStatus(422)->assertJsonPath('message', 'This order is already paid, so its total can’t be changed.');
    }

    public function test_a_paid_total_is_locked_and_an_old_page_cannot_overwrite(): void
    {
        $paid = $this->order(payment: PaymentStatus::Paid);
        $this->save($paid, ['items' => [$paid->items->sole()->getKey() => 1]])->assertStatus(422)->assertJsonPath('message', 'This order is already paid, so its total can’t be changed.');
        $this->save($paid, ['first_name' => 'Pat'])->assertOk();

        $order = $this->order();
        $old = $this->form($order, ['first_name' => 'Old page']);
        $this->save($order, ['first_name' => 'New page'])->assertOk();
        $this->putJson(route('admin.orders.edit.update', $order), $old)->assertStatus(422)
            ->assertJsonPath('message', 'Someone changed this order after you opened it. Refresh the page and make your changes again.');
        $this->assertSame('New page', $order->fresh()->order_first_name);
    }

    public function test_product_search_lists_published_items_in_stock(): void
    {
        $gin = $this->product('Dry Gin', 30.50, stock: 4);
        $gin->productItem->update(['product_item_gtin' => '00012345678905']);
        $this->product('Dry Gin Empty', 20, stock: 0);
        $this->product('Dry Gin Draft', 20, status: ProductStatus::Draft);
        $search = fn (string $q) => $this->getJson(route('admin.products.search', ['q' => $q]))->assertOk()->json('products');

        $this->assertSame(['Dry Gin'], array_column($search('gin dry'), 'name'));
        $this->assertSame([$gin->product_item_id, 3050, 4], [$search('dry gin')[0]['id'], $search('dry gin')[0]['cents'], $search('dry gin')[0]['stock']]);
        $this->assertSame(['Dry Gin'], array_column($search('012345678905'), 'name'));
        $this->assertSame(['Dry Gin'], array_column($search($gin->pos_item_bottlepos_id), 'name'));
        $this->assertSame([], $search('%'));
    }

    public function test_shop_managers_can_edit_and_everyone_else_cannot(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->save($order, ['first_name' => 'Pat'])->assertOk();

        auth('admin')->logout();
        $this->actingAs(User::factory()->create(), 'web');
        $this->save($order, ['first_name' => 'Eve'])->assertUnauthorized();
        $this->postJson(route('admin.orders.edit.preview', $order), ['fulfilment' => 'pickup'])->assertUnauthorized();
        $this->getJson(route('admin.products.search', ['q' => 'gin']))->assertUnauthorized();
        $this->assertSame('Pat', $order->fresh()->order_first_name);
    }

    public function test_promo_codes_keep_working_after_the_product_is_deleted(): void
    {
        foreach (['department', 'product'] as $for) {
            $pos = $this->product("House {$for}", 25);
            $item = $pos->productItem;
            $order = $this->order(['order_discount_total' => 5, 'order_tax_total' => 4.39, 'order_total' => 49.39], $pos);
            $order->items()->update(['department_id' => $item->family->department_id, 'order_item_discount_amount' => 5]);
            $order->appliedCoupons()->create([
                'order_applied_coupon_code' => 'TEN', 'order_applied_coupon_discount_type' => CouponDiscountType::Percentage, 'order_applied_coupon_discount_value' => 10, 'order_applied_coupon_discount_amount' => 5,
                'order_applied_coupon_snapshot' => [
                    'products' => $for === 'product' ? (string) $item->getKey() : null, 'product_type' => $for === 'department' ? $item->family->department->department_key : null,
                    'lines' => [['pos_item_id' => $pos->getKey(), 'product_item_id' => $item->getKey(), 'discount' => '5.00']],
                ],
            ]);
            $family = $item->family;
            $item->delete();
            $family->delete();

            // One less and back: 10% of $25.00, then of $50.00.
            $line = $order->items()->sole();
            $this->assertNull($line->product_item_id);
            foreach ([1 => '2.50', 2 => '5.00'] as $quantity => $discount) {
                $this->save($order, ['items' => [$line->getKey() => $quantity]])->assertOk();
                $this->assertSame($discount, $order->fresh()->order_discount_total, "{$for} {$quantity}");
            }
        }
    }

    public function test_a_deleted_product_a_promo_code_excludes_still_gets_no_discount(): void
    {
        $pos = $this->product('House Red', 25);
        $item = $pos->productItem;
        $order = $this->order([], $pos);
        $order->appliedCoupons()->create([
            'order_applied_coupon_code' => 'TEN', 'order_applied_coupon_discount_type' => CouponDiscountType::Percentage, 'order_applied_coupon_discount_value' => 10, 'order_applied_coupon_discount_amount' => 0,
            'order_applied_coupon_snapshot' => ['exclude_products' => (string) $item->getKey(), 'lines' => []],
        ]);
        $item->delete();

        $this->save($order, ['items' => [$order->items()->sole()->getKey() => 1]])->assertOk();
        $this->assertSame('0.00', $order->fresh()->order_discount_total);
    }
}
