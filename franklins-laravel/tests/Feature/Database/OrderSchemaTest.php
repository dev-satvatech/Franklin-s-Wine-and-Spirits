<?php

namespace Tests\Feature\Database;

use App\Enums\DeliveryStatus;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Store;
use App\Models\StoreItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_have_first_and_last_name_and_phone(): void
    {
        $user = User::factory()->create(['phone' => '+16155550100']);

        $this->assertNotEmpty($user->first_name);
        $this->assertNotEmpty($user->last_name);
        $this->assertSame('+16155550100', $user->fresh()->phone);
        $this->assertFalse(\Schema::hasColumn('users', 'name'));
        $this->assertFalse(\Schema::hasColumn('users', 'date_of_birth'));
    }

    public function test_cart_items_hold_no_price_and_are_unique_per_store_item(): void
    {
        $storeItem = StoreItem::factory()->create();
        $cart = Cart::create(['session_id' => 'abc', 'store_id' => $storeItem->store_id]);
        $cart->items()->create(['store_item_id' => $storeItem->id, 'quantity' => 2]);

        $this->assertFalse(\Schema::hasColumn('cart_items', 'price'));
        $this->assertTrue($cart->items->first()->storeItem->is($storeItem));

        $this->expectException(QueryException::class);
        $cart->items()->create(['store_item_id' => $storeItem->id, 'quantity' => 1]);
    }

    public function test_guest_order_with_items_and_pending_cod_payment(): void
    {
        $order = Order::factory()->create(['user_id' => null, 'subtotal' => '41.98', 'total' => '41.98']);
        OrderItem::factory()->count(2)->for($order)->create(['unit_price' => '20.99', 'line_total' => '20.99']);
        Payment::create(['order_id' => $order->id, 'amount' => $order->total]);

        $order->refresh();

        $this->assertNull($order->user);
        $this->assertSame(OrderStatus::Received, $order->status);
        $this->assertSame(Fulfilment::Pickup, $order->fulfilment);
        $this->assertCount(2, $order->items);
        $this->assertSame('41.98', $order->total);

        $payment = $order->payments->first()->fresh();
        $this->assertSame(PaymentMethod::Cod, $payment->method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNull($payment->paid_at);
    }

    public function test_order_number_is_unique(): void
    {
        Order::factory()->create(['number' => 'FWS-1']);

        $this->expectException(QueryException::class);
        Order::factory()->create(['number' => 'FWS-1']);
    }

    public function test_order_item_snapshot_survives_store_item_removal(): void
    {
        $storeItem = StoreItem::factory()->create();
        $line = OrderItem::factory()->create([
            'store_item_id' => $storeItem->id,
            'pos_item_id' => $storeItem->pos_item_id,
            'name' => "Tito's Handmade Vodka",
            'unit_price' => '32.99',
        ]);

        $storeItem->delete();
        $line->refresh();

        $this->assertNull($line->store_item_id);
        $this->assertSame("Tito's Handmade Vodka", $line->name);
        $this->assertSame('32.99', $line->unit_price);
    }

    public function test_an_order_with_payments_cannot_be_deleted(): void
    {
        $order = Order::factory()->create();
        Payment::create(['order_id' => $order->id, 'amount' => 0]);

        $this->expectException(QueryException::class);
        $order->delete();
    }

    public function test_doordash_delivery_links_order_and_order_items(): void
    {
        $order = Order::factory()->delivery()->create();
        [$first, $second] = OrderItem::factory()->count(2)->for($order)->create(['quantity' => 2]);

        $delivery = Delivery::create([
            'order_id' => $order->id,
            'provider' => 'doordash',
            'external_delivery_id' => 'FWS-D-'.$order->id,
        ]);
        $delivery->orderItems()->attach([$first->id => ['quantity' => 2], $second->id => ['quantity' => 1]]);
        $delivery->events()->create(['provider_status' => 'created', 'occurred_at' => now()]);

        $delivery->refresh();

        $this->assertSame(DeliveryStatus::Requested, $delivery->status);
        $this->assertTrue($order->deliveries->first()->is($delivery));
        $this->assertCount(2, $delivery->orderItems);
        $this->assertSame(1, $delivery->orderItems->firstWhere('id', $second->id)->pivot->quantity);
        $this->assertTrue($first->deliveries->first()->is($delivery));
        $this->assertCount(1, $delivery->events);
        $this->assertSame(Fulfilment::Delivery, $order->fresh()->fulfilment);
    }

    public function test_external_delivery_id_is_unique_per_provider(): void
    {
        $order = Order::factory()->delivery()->create();
        Delivery::create(['order_id' => $order->id, 'provider' => 'doordash', 'external_delivery_id' => 'X1']);

        $this->expectException(QueryException::class);
        Delivery::create(['order_id' => $order->id, 'provider' => 'doordash', 'external_delivery_id' => 'X1']);
    }

    public function test_a_store_cannot_be_deleted_while_it_has_orders(): void
    {
        $store = Store::factory()->create();
        Order::factory()->for($store)->create();

        $this->expectException(QueryException::class);
        $store->delete();
    }
}
