<?php

namespace Tests\Feature\Backend;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/** "Next Status" for the ticked orders on the orders list. */
class OrderBulkTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->manager = User::factory()->shopManager()->create(), 'admin');
    }

    private function order(OrderStatus $status, Fulfilment $fulfilment = Fulfilment::Pickup): Order
    {
        return Order::factory()->create(['order_status' => $status, 'order_fulfilment' => $fulfilment]);
    }

    /** @param  list<Order>  $orders */
    private function send(array $orders, array $also = [], string $query = '')
    {
        $shown = collect($orders)->mapWithKeys(fn (Order $order) => [$order->order_number => $order->order_status->value])->all();

        return $this->postJson('/portal/orders/bulk/next-status'.$query, ['orders' => $shown] + $also);
    }

    public function test_each_order_moves_its_own_next_step(): void
    {
        Mail::fake();
        $new = $this->order(OrderStatus::Received);
        $preparing = $this->order(OrderStatus::BeingPacked);
        $ready = $this->order(OrderStatus::ReadyForPickup, Fulfilment::Delivery);
        $untouched = $this->order(OrderStatus::Received);

        $response = $this->send([$new, $preparing, $ready], ['email_customer' => '1'], '?status=new&q=&sort=created_asc')->assertOk()
            ->assertJsonPath('changed', 3)->assertJsonPath('complete', true)
            ->assertJsonPath('message', '3 orders moved to the next status')
            ->assertJsonPath('details', ['3 customer emails sent'])
            ->assertJsonPath('counts', ['open' => 4, 'new' => 1]);

        $this->assertSame([OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery, OrderStatus::Received],
            array_map(fn (Order $order) => $order->fresh()->order_status, [$new, $preparing, $ready, $untouched]));
        $this->assertSame($this->manager->id, $new->statusChanges()->sole()->user_id);
        Mail::assertSent(OrderStatusChanged::class, 3);

        // The same tab comes back, with links to the list and not to this button's address.
        $this->assertStringContainsString("#{$untouched->order_number}", $response->json('list'));
        $this->assertStringNotContainsString("#{$new->order_number}", $response->json('list'));
        $this->assertStringNotContainsString('bulk', $response->json('list').$response->json('tabs'));
    }

    public function test_orders_that_cannot_move_are_left_and_named(): void
    {
        Mail::fake();
        $pickup = $this->order(OrderStatus::ReadyForPickup);
        $driving = $this->order(OrderStatus::OutForDelivery, Fulfilment::Delivery);
        $cancelled = $this->order(OrderStatus::Cancelled);
        $new = $this->order(OrderStatus::Received);
        $moved = $this->order(OrderStatus::Received);
        Order::whereKey($moved->order_id)->update(['order_status' => OrderStatus::BeingPacked]); // by someone else, after this page opened

        $this->send([$pickup, $driving, $cancelled, $new, $moved])->assertOk()
            ->assertJsonPath('changed', 1)->assertJsonPath('complete', false)
            ->assertJsonPath('message', '1 order moved to the next status')
            ->assertJsonPath('details', [
                "Not changed: #{$pickup->order_number}, #{$driving->order_number} (check the 21+ ID on the order page to complete)",
                "Not changed: #{$cancelled->order_number} (no next status)",
                "Not changed: #{$moved->order_number} (the status was already changed by someone else)",
            ]);
        $this->assertSame([OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery, OrderStatus::Cancelled, OrderStatus::BeingPacked, OrderStatus::BeingPacked],
            array_map(fn (Order $order) => $order->fresh()->order_status, [$pickup, $driving, $cancelled, $new, $moved]));
        Mail::assertNothingSent(); // the box was not ticked

        $this->send([$pickup])->assertOk()->assertJsonPath('changed', 0)->assertJsonPath('message', 'No orders were changed');
    }

    public function test_the_changes_stay_when_the_mail_server_is_down(): void
    {
        $orders = [$this->order(OrderStatus::Received), $this->order(OrderStatus::Received), $this->order(OrderStatus::Received)];
        Mail::shouldReceive('to')->twice()->andThrow(new RuntimeException('Connection refused')); // and not a third time

        $this->send($orders, ['email_customer' => '1'])->assertOk()->assertJsonPath('changed', 3)
            ->assertJsonPath('details', ['0 of 3 customer emails sent, the rest could not be sent']);
        $this->assertSame(3, Order::where('order_status', OrderStatus::BeingPacked)->count());
    }

    public function test_the_request_is_checked(): void
    {
        $url = '/portal/orders/bulk/next-status';
        $this->postJson($url, [])->assertStatus(422)->assertJsonPath('message', 'Select at least one order.');
        $this->postJson($url, ['orders' => ['100001' => 'nonsense']])->assertStatus(422);
        $this->postJson($url, ['orders' => array_fill(100001, 26, 'received')])->assertStatus(422)->assertJsonPath('message', 'Select at most 25 orders at a time.');
        $this->postJson($url, ['orders' => ['abc' => 'received']])->assertStatus(422);
        $this->postJson($url, ['orders' => ['999999' => 'received']])->assertOk()->assertJsonPath('changed', 0);

        auth('admin')->logout();
        $order = $this->order(OrderStatus::Received);
        $this->send([$order])->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'web');
        $this->send([$order])->assertUnauthorized();
        $this->assertSame(OrderStatus::Received, $order->fresh()->order_status);
    }
}
