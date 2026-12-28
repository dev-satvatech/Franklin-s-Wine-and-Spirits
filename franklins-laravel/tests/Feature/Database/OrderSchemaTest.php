<?php

namespace Tests\Feature\Database;

use App\Enums\AddressType;
use App\Enums\CouponDiscountType;
use App\Enums\DeliveryStatus;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Delivery;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderAppliedCoupon;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PosItem;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Wishlist;
use App\Services\Orders\OrderNumberGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_role_dob_and_promotions_consent(): void
    {
        $user = User::factory()->create([
            'user_phone' => '+16155550100',
            'user_dob' => '1990-05-01',
            'user_agree_promotions' => true,
        ])->fresh();

        $this->assertSame(['customer'], $user->getRoleNames()->all());
        $this->assertSame('1990-05-01', $user->user_dob->toDateString());
        $this->assertTrue($user->user_agree_promotions);
        $this->assertArrayNotHasKey('user_dob', $user->toArray());
        $this->assertFalse(Schema::hasColumn('users', 'name'));
    }

    public function test_user_can_save_several_addresses(): void
    {
        $user = User::factory()->create();
        UserAddress::factory()->for($user)->create(['user_address_type' => AddressType::Billing]);
        UserAddress::factory()->count(2)->for($user)->create(['user_address_type' => AddressType::Shipping]);

        $this->assertCount(3, $user->addresses);
        $this->assertSame(AddressType::Billing, $user->addresses->first()->user_address_type);
        $this->assertSame(0, (int) DB::table('user_addresses')->min('user_address_type'));
    }

    public function test_wishlist_holds_many_items_once_each(): void
    {
        $user = User::factory()->create();
        [$a, $b] = ProductItem::factory()->count(2)->create();
        Wishlist::create(['user_id' => $user->id, 'product_item_id' => $a->product_item_id]);
        Wishlist::create(['user_id' => $user->id, 'product_item_id' => $b->product_item_id]);

        $this->assertCount(2, $user->wishlists);
        $this->assertTrue($user->wishlists->first()->productItem->is($a));

        $this->expectException(QueryException::class);
        Wishlist::create(['user_id' => $user->id, 'product_item_id' => $a->product_item_id]);
    }

    public function test_cart_items_hold_no_price_and_are_unique_per_pos_item(): void
    {
        $posItem = PosItem::factory()->create();
        $cart = Cart::create(['cart_session_id' => 'abc']);
        $cart->items()->create(['pos_item_id' => $posItem->pos_item_id, 'cart_item_quantity' => 2]);

        $this->assertFalse(Schema::hasColumn('cart_items', 'cart_item_price'));
        $this->assertTrue($cart->items->first()->posItem->is($posItem));

        $this->expectException(QueryException::class);
        $cart->items()->create(['pos_item_id' => $posItem->pos_item_id, 'cart_item_quantity' => 1]);
    }

    public function test_order_numbers_count_up_from_100001(): void
    {
        $generator = new OrderNumberGenerator;

        $numbers = [];
        foreach (range(1, 3) as $i) {
            $number = DB::transaction(function () use ($generator) {
                $number = $generator->next();
                Order::factory()->create(['order_number' => $number]);

                return $number;
            });
            $numbers[] = $number;
        }

        $this->assertSame([100001, 100002, 100003], $numbers);
        $this->assertSame('#100001', OrderNumberGenerator::display(100001));
    }

    public function test_order_number_is_unique(): void
    {
        Order::factory()->create(['order_number' => 100001]);

        $this->expectException(QueryException::class);
        Order::factory()->create(['order_number' => 100001]);
    }

    public function test_orders_have_no_address_columns_and_have_tax_total(): void
    {
        foreach (['order_street', 'order_city', 'order_zip', 'order_apt'] as $column) {
            $this->assertFalse(Schema::hasColumn('orders', $column));
        }

        $order = Order::factory()->create()->fresh();
        $this->assertSame('0.00', $order->order_tax_total);
    }

    public function test_same_billing_and_shipping_is_stored_once(): void
    {
        $order = Order::factory()->delivery()->create(['order_billing_same_as_shipping' => true]);
        $shipping = OrderAddress::factory()->for($order)->create();

        $order->load('addresses');

        $this->assertCount(1, $order->addresses);
        $this->assertTrue($order->shippingAddress()->is($shipping));
        $this->assertTrue($order->billingAddress()->is($shipping));
    }

    public function test_different_billing_and_shipping_are_stored_separately(): void
    {
        $order = Order::factory()->delivery()->create(['order_billing_same_as_shipping' => false]);
        $shipping = OrderAddress::factory()->for($order)->create();
        $billing = OrderAddress::factory()->billing()->for($order)->create();

        $order->load('addresses');

        $this->assertCount(2, $order->addresses);
        $this->assertTrue($order->billingAddress()->is($billing));
        $this->assertTrue($order->shippingAddress()->is($shipping));

        $this->expectException(QueryException::class);
        OrderAddress::factory()->billing()->for($order)->create();
    }

    public function test_order_address_is_a_snapshot_of_the_saved_address(): void
    {
        $saved = UserAddress::factory()->create(['user_address_line_1' => '1 Old Rd']);
        $order = Order::factory()->delivery()->create(['user_id' => $saved->user_id]);
        $snapshot = OrderAddress::factory()->for($order)->create(['order_address_line_1' => $saved->user_address_line_1]);

        $saved->update(['user_address_line_1' => '2 New Ave']);

        $this->assertSame('1 Old Rd', $snapshot->fresh()->order_address_line_1);
    }

    public function test_guest_order_with_items_coupon_and_pending_cod_payment(): void
    {
        $order = Order::factory()->create([
            'user_id' => null,
            'order_subtotal' => '41.98',
            'order_discount_total' => '4.20',
            'order_total' => '37.78',
        ]);
        OrderItem::factory()->count(2)->for($order)->create(['order_item_unit_price' => '20.99', 'order_item_line_total' => '20.99']);
        OrderAppliedCoupon::create([
            'order_id' => $order->order_id,
            'order_applied_coupon_code' => 'SAVE10',
            'order_applied_coupon_discount_type' => CouponDiscountType::Percentage,
            'order_applied_coupon_discount_value' => '10.00',
            'order_applied_coupon_discount_amount' => '4.20',
            'order_applied_coupon_snapshot' => ['min_subtotal' => 0],
        ]);
        Payment::create(['order_id' => $order->order_id, 'payment_amount' => $order->order_total]);

        $order->refresh();

        $this->assertNull($order->user);
        $this->assertSame(OrderStatus::Received, $order->order_status);
        $this->assertSame(Fulfilment::Pickup, $order->order_fulfilment);
        $this->assertCount(2, $order->items);
        $this->assertSame('4.20', $order->appliedCoupons->first()->order_applied_coupon_discount_amount);

        $payment = $order->payments->first()->fresh();
        $this->assertSame(PaymentMethod::Cod, $payment->payment_method);
        $this->assertSame(PaymentStatus::Pending, $payment->payment_status);
        $this->assertNull($payment->payment_paid_at);
    }

    public function test_order_item_snapshot_survives_pos_item_removal(): void
    {
        $posItem = PosItem::factory()->create();
        $line = OrderItem::factory()->create([
            'pos_item_id' => $posItem->pos_item_id,
            'order_item_bottlepos_id' => $posItem->pos_item_bottlepos_id,
            'order_item_name' => "Tito's Handmade Vodka",
            'order_item_unit_price' => '32.99',
        ]);

        $posItem->delete();
        $line->refresh();

        $this->assertNull($line->pos_item_id);
        $this->assertSame("Tito's Handmade Vodka", $line->order_item_name);
        $this->assertSame('32.99', $line->order_item_unit_price);
    }

    public function test_an_order_with_payments_cannot_be_deleted(): void
    {
        $order = Order::factory()->create();
        Payment::create(['order_id' => $order->order_id, 'payment_amount' => 0]);

        $this->expectException(QueryException::class);
        $order->delete();
    }

    public function test_doordash_and_uber_partners_exist(): void
    {
        $this->assertSame(['doordash', 'uber'], DeliveryPartner::orderBy('delivery_partner_sort_order')->pluck('delivery_partner_code')->all());
    }

    public function test_delivery_links_partner_order_and_order_items(): void
    {
        $order = Order::factory()->delivery()->create();
        [$first, $second] = OrderItem::factory()->count(2)->for($order)->create(['order_item_quantity' => 2]);
        $uber = DeliveryPartner::where('delivery_partner_code', 'uber')->first();

        $delivery = Delivery::create([
            'order_id' => $order->order_id,
            'delivery_partner_id' => $uber->delivery_partner_id,
            'delivery_external_delivery_id' => 'FWS-D-'.$order->order_id,
        ]);
        $delivery->orderItems()->attach([
            $first->order_item_id => ['delivery_item_quantity' => 2],
            $second->order_item_id => ['delivery_item_quantity' => 1],
        ]);
        $delivery->events()->create(['delivery_event_partner_status' => 'created', 'delivery_event_occurred_at' => now()]);

        $delivery->refresh();

        $this->assertSame(DeliveryStatus::Requested, $delivery->delivery_status);
        $this->assertSame('USD', $delivery->delivery_currency);
        $this->assertTrue($delivery->partner->is($uber));
        $this->assertTrue($order->deliveries->first()->is($delivery));
        $this->assertCount(2, $delivery->orderItems);
        $this->assertSame(1, $delivery->orderItems->firstWhere('order_item_id', $second->order_item_id)->pivot->delivery_item_quantity);
        $this->assertTrue($first->deliveries->first()->is($delivery));
        $this->assertCount(1, $delivery->events);
        $this->assertCount(1, $uber->deliveries);
    }

    public function test_external_delivery_id_is_unique_per_partner(): void
    {
        $order = Order::factory()->delivery()->create();
        [$doordash, $uber] = DeliveryPartner::orderBy('delivery_partner_sort_order')->get();
        $make = fn (DeliveryPartner $partner) => Delivery::create([
            'order_id' => $order->order_id,
            'delivery_partner_id' => $partner->delivery_partner_id,
            'delivery_external_delivery_id' => 'X1',
        ]);

        $make($doordash);
        $make($uber);

        $this->expectException(QueryException::class);
        $make($doordash);
    }
}
