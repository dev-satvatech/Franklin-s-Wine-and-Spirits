<?php

namespace Tests\Feature\Backend;

use App\Enums\AddressType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday, 2:30 PM in the store (UTC-6).
        $this->travelTo('2026-12-22 20:30:00');
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function order(int $number, array $attributes = [], PaymentStatus $payment = PaymentStatus::Pending): Order
    {
        $order = Order::factory()->create(['order_number' => $number] + $attributes);
        $order->payments()->create([
            'payment_method' => PaymentMethod::Cod,
            'payment_status' => $payment,
            'payment_amount' => $order->order_total,
            'payment_paid_at' => $payment === PaymentStatus::Paid ? now() : null,
        ]);

        return $order;
    }

    /** @return list<int> the order numbers listed, in order */
    private function listed(array $query): array
    {
        return $this->get(route('admin.orders.index', $query))->assertOk()->viewData('orders')->pluck('number')->all();
    }

    public function test_the_list_opens_on_all_orders_and_each_tab_shows_its_status(): void
    {
        foreach (array_values(OrderStatus::cases()) as $i => $status) {
            $this->order(100001 + $i, ['order_status' => $status]);
        }

        $this->assertCount(8, $this->listed([]));
        $this->assertCount(8, $this->listed(['status' => 'nonsense']));
        $this->assertMatchesRegularExpression('/status=all" class="tab"\s+aria-current="page"/', $this->get('/portal/orders')->getContent());
        $this->assertSame([100001], $this->listed(['status' => 'new']));
        $this->assertSame([100002], $this->listed(['status' => 'preparing']));
        $this->assertSame([100003], $this->listed(['status' => 'ready']));
        $this->assertSame([100004], $this->listed(['status' => 'out_for_delivery']));
        $this->assertSame([100005], $this->listed(['status' => 'delivery_failed']));
        $this->assertSame([100006], $this->listed(['status' => 'completed']));
        $this->assertSame([100007], $this->listed(['status' => 'cancelled']));
        $this->assertSame([100008], $this->listed(['status' => 'refunded']));
        $this->assertCount(8, $this->listed(['status' => 'all']));

        // Side menu: five orders are still open.
        $this->get('/portal/orders')->assertSee('5 open orders');
    }

    public function test_every_tab_shows_a_count_that_matches_its_list(): void
    {
        foreach ([OrderStatus::Received, OrderStatus::Completed, OrderStatus::Completed, OrderStatus::Cancelled, OrderStatus::Refunded] as $i => $status) {
            $this->order(100001 + $i, ['order_status' => $status, 'order_fulfilment' => $i === 1 ? 'delivery' : 'pickup']);
        }

        $counts = fn (array $query) => $this->get('/portal/orders?'.http_build_query($query))->assertOk()->viewData('counts');
        $this->assertSame(['new' => 1, 'preparing' => 0, 'ready' => 0, 'out_for_delivery' => 0, 'delivery_failed' => 0, 'completed' => 2, 'cancelled' => 1, 'refunded' => 1, 'all' => 5], $counts([]));
        $this->assertSame(9, substr_count($this->get('/portal/orders')->getContent(), 'class="tab__count'));
        $this->get('/portal/orders')->assertSeeInOrder(['aria-label="Order status"', 'All orders', 'New', 'Preparing', 'Ready for pickup', 'Out for delivery', 'Delivery failed', 'Completed', 'Cancelled', 'Refunded', '</nav>'], false);

        // Only the open tab's number is blue.
        foreach (['all', 'new', 'cancelled'] as $tab) {
            $html = $this->get('/portal/orders?status='.$tab)->getContent();
            $this->assertSame(1, substr_count($html, 'tab__count--accent'));
            $this->assertMatchesRegularExpression('/aria-current="page"\s*>[^<]*<span class="tab__count tab__count--accent"/', $html);
        }

        // The numbers follow the filters, whichever tab is open.
        foreach ([['type' => 'pickup'], ['q' => '100003'], ['date' => 'yesterday'], ['payment' => 'pay_at_door']] as $filter) {
            foreach ($counts($filter + ['status' => 'cancelled']) as $tab => $count) {
                $this->assertCount($count, $this->listed($filter + ['status' => $tab]), json_encode($filter).$tab);
            }
        }
    }

    public function test_a_row_shows_the_order_and_links_to_it(): void
    {
        $user = User::factory()->create();
        $this->order(100001, ['user_id' => $user->id, 'order_status' => OrderStatus::Completed]);
        $order = $this->order(100002, [
            'user_id' => $user->id, 'order_fulfilment' => 'delivery', 'order_first_name' => 'Maria', 'order_last_name' => 'Lopez',
            'order_phone' => '+16155550142', 'order_total' => 86.47, 'order_placed_at' => now()->subMinutes(2),
        ]);
        OrderAddress::factory()->create(['order_id' => $order->order_id, 'order_address_type' => AddressType::Shipping, 'order_address_city' => 'Lebanon']);
        OrderItem::factory()->create(['order_id' => $order->order_id, 'order_item_quantity' => 2]);
        OrderItem::factory()->create(['order_id' => $order->order_id, 'order_item_quantity' => 1]);

        $this->get('/portal/orders')->assertOk()
            ->assertSee(url('/portal/orders/100002'))
            ->assertSeeInOrder(['#100002', '2 min ago', 'Delivery', 'Lebanon', 'Maria Lopez', '(2)', '(615) 555-0142', 'Pay at door', 'New', '$86.47', '3 items', 'View']);
    }

    public function test_search_finds_number_phone_name_and_email(): void
    {
        $this->order(100001, ['order_first_name' => 'Maria', 'order_last_name' => 'Lopez', 'order_phone' => '+16155550142', 'order_email' => 'maria@example.com']);
        $this->order(100002, ['order_first_name' => 'James', 'order_last_name' => 'Carter', 'order_phone' => '+16155550188', 'order_email' => 'james@example.com']);

        foreach (['100001', '#100001', '(615) 555-0142', '555-0142', 'lopez', 'Maria Lopez', 'maria@example.com'] as $search) {
            $this->assertSame([100001], $this->listed(['q' => $search]), $search);
        }
        foreach (['Maria Carter', '%', '_', '999999', "' OR 1=1 --"] as $search) {
            $this->assertSame([], $this->listed(['q' => $search]), $search);
        }
        // Array values and other junk are ignored.
        $this->assertCount(2, $this->listed(['q' => ['x'], 'sort' => 'nope', 'date' => ['a'], 'page' => 'abc']));
    }

    public function test_type_and_payment_filters(): void
    {
        $this->order(100001, ['order_fulfilment' => 'pickup']);
        $this->order(100002, ['order_fulfilment' => 'delivery']);
        $this->order(100003, ['order_fulfilment' => 'delivery'], PaymentStatus::Paid);

        $this->assertSame([100001], $this->listed(['type' => 'pickup']));
        $this->assertEqualsCanonicalizing([100002, 100003], $this->listed(['type' => 'delivery']));
        $this->assertSame([100001], $this->listed(['payment' => 'pay_at_pickup']));
        $this->assertSame([100002], $this->listed(['payment' => 'pay_at_door']));
        $this->assertSame([100003], $this->listed(['payment' => 'paid']));
        $this->assertSame([], $this->listed(['payment' => 'paid', 'type' => 'pickup']));
    }

    public function test_dates_are_the_stores_days_not_utc_days(): void
    {
        $this->order(100001, ['order_placed_at' => '2026-12-22 06:00:00']); // Dec 22, 12:00 AM in the store
        $this->order(100002, ['order_placed_at' => '2026-12-22 05:59:59']); // Dec 21, 11:59 PM in the store
        $this->order(100003, ['order_placed_at' => '2026-12-10 18:00:00']);
        $this->order(100004, ['order_placed_at' => '2026-10-01 18:00:00']);

        $list = fn (array $query) => $this->listed($query + ['sort' => 'created_desc']);
        $this->assertSame([100001], $list(['date' => 'today']));
        $this->assertSame([100002], $list(['date' => 'yesterday']));
        $this->assertSame([100001, 100002], $list(['date' => '7d']));
        $this->assertSame([100001, 100002, 100003], $list(['date' => '30d']));
        $this->assertSame([100002, 100003], $list(['date' => 'custom', 'from' => '2026-12-10', 'to' => '2026-12-21']));
        $this->assertSame([100003, 100004], $list(['date' => 'custom', 'to' => '2026-12-10']));
        $this->assertCount(4, $list(['date' => 'custom', 'from' => '2026-02-31', 'to' => 'soon']));
        $this->get('/portal/orders?date=yesterday')->assertSee('12/21/26 11:59 PM');
    }

    public function test_sorting(): void
    {
        $this->order(100001, ['order_total' => 50, 'order_placed_at' => now()->subHours(3), 'order_updated_at' => now()]);
        $this->order(100002, ['order_total' => 90, 'order_placed_at' => now()->subHours(2), 'order_updated_at' => now()->subHour()]);
        $this->order(100003, ['order_total' => 70, 'order_placed_at' => now()->subHour(), 'order_updated_at' => now()->subMinutes(30)]);

        $this->assertSame([100001, 100003, 100002], $this->listed([]));
        $this->assertSame([100003, 100002, 100001], $this->listed(['sort' => 'created_desc']));
        $this->assertSame([100001, 100002, 100003], $this->listed(['sort' => 'created_asc']));
        $this->assertSame([100002, 100003, 100001], $this->listed(['sort' => 'total_desc']));
    }

    public function test_pages_keep_the_filters_and_the_query_count_does_not_grow(): void
    {
        $this->order(100001);
        $this->get('/portal/orders');
        DB::enableQueryLog();
        $this->get('/portal/orders');
        $one = count(DB::getQueryLog());

        for ($i = 2; $i <= 30; $i++) {
            $this->order(100000 + $i);
        }
        DB::flushQueryLog();
        $response = $this->get('/portal/orders?type=pickup');
        $this->assertLessThanOrEqual($one, count(DB::getQueryLog()));

        $response->assertSee('Showing 1–25 of 30 orders')->assertSee('type=pickup&amp;page=2', false);
        $this->get('/portal/orders?type=pickup&page=2')->assertSee('Showing 26–30 of 30 orders');
        $this->get('/portal/orders?type=pickup&page=99')->assertSee('Showing 26–30 of 30 orders');
        $this->get('/portal/orders?status=cancelled')->assertSee('No orders here');
    }

    public function test_the_order_page_is_found_by_its_order_number(): void
    {
        $order = $this->order(100007);

        $this->assertNotSame(100007, $order->order_id);
        $this->get('/portal/orders/100007')->assertOk()->assertSee('Order #100007');
        $this->get('/portal/orders/'.$order->order_id)->assertNotFound();
        $this->get('/portal/orders/abc')->assertNotFound();
        $this->get('/portal/orders/99999999999999999999')->assertNotFound();
    }

    public function test_a_delivery_order_page_shows_everything_on_the_order(): void
    {
        $user = User::factory()->create(['created_at' => '2025-03-01 12:00:00']);
        $this->order(100001, ['user_id' => $user->id, 'order_total' => 20, 'order_status' => OrderStatus::Cancelled]);
        $order = $this->order(100002, [
            'user_id' => $user->id, 'order_fulfilment' => 'delivery', 'order_status' => OrderStatus::OutForDelivery,
            'order_first_name' => 'Maria', 'order_last_name' => 'Lopez', 'order_phone' => '+16155550142', 'order_notes' => 'Ring the bell <b>twice</b>',
            'order_subtotal' => 63.97, 'order_discount_total' => 5, 'order_delivery_fee' => 5, 'order_tax_total' => 5.75, 'order_total' => 69.72,
            'order_placed_at' => '2026-12-22 20:00:00',
        ]);
        OrderAddress::factory()->create([
            'order_id' => $order->order_id, 'order_address_type' => AddressType::Shipping, 'order_address_line_1' => '12 Main St',
            'order_address_city' => 'Lebanon', 'order_address_state' => 'TN', 'order_address_postal_code' => '37087',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->order_id, 'order_item_name' => 'Test Vodka', 'order_item_gtin' => '00012345678905', 'order_item_bottlepos_id' => 'POS-9',
            'order_item_unit_price' => 21.99, 'order_item_quantity' => 2, 'order_item_line_total' => 43.98, 'order_item_tax_rate' => 0.0975,
        ]);

        $this->get('/portal/orders/100002')->assertOk()
            ->assertSee('Placed Dec 22, 2026 at 2:00 PM · from Website · Due by 3:00 PM')
            ->assertSeeInOrder(['Test Vodka', '750ml · UPC 00012345678905 · POS ID POS-9', '$21.99 × 2', '$43.98'])
            ->assertSeeInOrder(['Subtotal', '$63.97', 'Promo', '−$5.00', 'Delivery fee', '$5.00', 'Tax (9.75%)', '$5.75', 'Total', '$69.72', 'Pay at door'])
            ->assertSeeInOrder(['Deliver to', '12 Main St', 'Lebanon, TN 37087', 'Today, 2:00 – 3:00 PM'])
            ->assertSee('query=12%20Main%20St%2C%20Lebanon%2C%20TN%2037087', false)
            ->assertSee('Ring the bell &lt;b&gt;twice&lt;/b&gt;', false)
            // Two orders placed; the cancelled one is not counted as money spent.
            ->assertSeeInOrder(['Customer since 2025 · 2 orders', '(615) 555-0142', 'Total spent', '$69.72', 'Average order', '$69.72'])
            ->assertSeeInOrder(['Payment', 'Due', 'Pay at door', 'Same as delivery address'])
            ->assertDontSee('Edit order');
    }

    public function test_a_guest_pickup_order_page(): void
    {
        $this->order(100001, [
            'order_first_name' => 'Kevin', 'order_scheduled_for' => '2026-12-23 21:15:00', 'order_placed_at' => '2026-12-22 20:00:00',
        ], PaymentStatus::Paid);

        $this->get('/portal/orders/100001')->assertOk()
            ->assertSee('Due by Dec 23, 3:15 PM')
            ->assertSeeInOrder(['New', 'Preparing', 'Ready for pickup', 'Picked up'])
            ->assertSeeInOrder(['Pickup person', 'Kevin', 'Ready by', 'Wed, Dec 23, 3:15 PM', 'Chosen by the customer'])
            ->assertSee('Payment received')
            ->assertSee('Guest, no account')
            ->assertSee('Not collected for pickup orders')
            ->assertDontSee('Delivery method');
    }

    public function test_every_status_renders_on_the_order_page(): void
    {
        foreach (array_values(OrderStatus::cases()) as $i => $status) {
            $this->order(100001 + $i, ['order_status' => $status, 'order_fulfilment' => in_array($status, [OrderStatus::OutForDelivery, OrderStatus::DeliveryFailed], true) ? 'delivery' : 'pickup']);
            $done = substr_count($this->get('/portal/orders/'.(100001 + $i))->assertOk()->getContent(), 'step is-done');
            $this->assertSame(['received' => 0, 'being_packed' => 1, 'ready_for_pickup' => 2, 'out_for_delivery' => 3, 'delivery_failed' => 3, 'completed' => 4, 'cancelled' => 0, 'refunded' => 0][$status->value], $done, $status->value);
        }
    }
}
