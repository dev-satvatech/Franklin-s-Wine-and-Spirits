<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday, 2:30 PM in the store (UTC-6).
        $this->travelTo('2026-12-22 20:30:00');
        $this->actingAs(User::factory()->admin()->create(['user_first_name' => 'Morgan']), 'admin');
    }

    private function order(string $placedAt, float $total, array $attributes = []): Order
    {
        return Order::factory()->create(['order_placed_at' => $placedAt, 'order_total' => $total] + $attributes);
    }

    public function test_an_empty_store_shows_zeros_not_sample_figures(): void
    {
        $this->get('/portal/dashboard')->assertOk()
            ->assertSee('Good afternoon, Morgan')->assertSee('Store open')->assertSee('Tuesday, December 22')
            ->assertSee('$0.00')->assertSee('No orders yet')->assertSee('Not connected')
            ->assertDontSee('$2,184');
    }

    public function test_the_store_shows_closed_after_hours(): void
    {
        $this->travelTo('2026-12-23 04:00:00'); // 10:00 PM on Tuesday

        $this->get('/portal/dashboard')->assertSee('Good evening')->assertSee('Store closed')->assertSee('Tuesday, December 22');
    }

    public function test_the_cards_add_up_orders_for_each_range(): void
    {
        $this->order('2026-12-22 16:00:00', 60);
        $this->order('2026-12-22 17:00:00', 40, ['order_fulfilment' => 'delivery', 'order_delivery_fee' => 5]);
        $this->order('2026-12-22 17:00:00', 500, ['order_status' => OrderStatus::Cancelled]);
        $this->order('2026-12-22 05:59:00', 30);  // yesterday, 11:59 PM in the store
        $this->order('2026-12-15 17:00:00', 80);  // last Tuesday, before 2:30 PM
        $this->order('2026-12-15 23:00:00', 900); // last Tuesday, after 2:30 PM: not in either comparison

        $ranges = $this->get('/portal/dashboard')->assertOk()->viewData('ranges');

        $this->assertSame(['value' => '$100.00', 'delta' => '+25.0%', 'up' => true, 'note' => 'vs. this time last Tuesday'], $ranges['today']['sales']);
        $this->assertSame(['value' => '2', 'delta' => '+100.0%', 'up' => true, 'note' => '1 pickup · 1 delivery'], $ranges['today']['orders']);
        $this->assertSame('$50.00', $ranges['today']['aov']['value']);
        $this->assertSame('−37.5%', $ranges['today']['aov']['delta']);
        $this->assertSame(['value' => '$5.00', 'delta' => null, 'up' => true, 'note' => '1 order with a delivery fee'], $ranges['today']['fees']);
        $this->assertSame('$130.00', $ranges['week']['sales']['value']);
        $this->assertSame('$1,110.00', $ranges['month']['sales']['value']);
    }

    public function test_the_chart_has_14_store_days_and_fits_its_axis(): void
    {
        $this->order('2026-12-22 16:00:00', 60);
        $this->order('2026-12-22 17:00:00', 90, ['order_fulfilment' => 'delivery']);
        $this->order('2026-12-22 05:59:00', 30);

        $chart = $this->get('/portal/dashboard')->viewData('chart');

        $this->assertSame(['$200', '$150', '$100', '$50', '$0'], $chart['axis']);
        $this->assertCount(14, $chart['days']);
        $this->assertSame(['9', '22'], [$chart['days'][0]['day'], $chart['days'][13]['day']]);
        $this->assertEquals([30, 45], [$chart['days'][13]['pickup'], $chart['days'][13]['delivery']]);
        $this->assertEquals([15, 0], [$chart['days'][12]['pickup'], $chart['days'][12]['delivery']]);
    }

    public function test_queue_and_recent_orders(): void
    {
        for ($i = 0; $i < 7; $i++) {
            Order::factory()->create(['order_number' => 100001 + $i, 'order_placed_at' => now()->subMinutes(70 - $i * 10)]);
        }

        $response = $this->get('/portal/dashboard')->assertSee('7 open orders')->assertSeeInOrder(['New — needs accepting', '7']);

        $this->assertSame([100007, 100006, 100005, 100004, 100003, 100002], $response->viewData('recentOrders')->pluck('number')->all());
        $response->assertSee(route('admin.orders.index', ['status' => 'out_for_delivery']));
    }

    public function test_the_order_queue_lists_every_status_with_its_count(): void
    {
        $counts = ['received' => 3, 'being_packed' => 2, 'out_for_delivery' => 1, 'completed' => 5, 'cancelled' => 4, 'refunded' => 1];
        foreach ($counts as $status => $orders) {
            Order::factory()->count($orders)->create(['order_status' => $status]);
        }

        $html = $this->get('/portal/dashboard')->assertOk()->assertSee('6 open orders')->getContent();
        preg_match_all('~<a href="[^"]*status=(\w+)" class="queue__item.*?queue__label">(.*?)</span>\s*<span class="queue__count">(.*?)</span>~s', $html, $rows, PREG_SET_ORDER);

        $this->assertSame([
            ['new', 'New — needs accepting', '3'],
            ['preparing', 'Preparing', '2'],
            ['ready', 'Ready for pickup', '0'],
            ['out_for_delivery', 'Out for delivery', '1'],
            ['delivery_failed', 'Delivery failed', '0'],
            ['completed', 'Completed', '5'],
            ['cancelled', 'Cancelled', '4'],
            ['refunded', 'Refunded', '1'],
        ], array_map(fn ($row) => [$row[1], trim($row[2]), $row[3]], $rows));
    }

    public function test_sync_and_products_that_need_attention(): void
    {
        SyncRun::create(['sync_run_type' => 'full', 'sync_run_status' => 'failed', 'sync_run_started_at' => now()->subMinutes(4), 'sync_run_updated_count' => 14]);
        $published = ProductFamily::factory()->create(['product_family_status' => 'published', 'category_id' => null]);
        ProductFamily::factory()->create(['product_family_status' => 'draft', 'category_id' => null]);
        $soldOut = ProductItem::factory()->create(['product_family_id' => $published->product_family_id, 'product_item_status' => 'published']);
        PosItem::factory()->create(['product_item_id' => $soldOut->product_item_id, 'pos_item_qty_on_hand' => 0, 'pos_item_is_active' => true]);
        $inStock = ProductItem::factory()->create(['product_family_id' => $published->product_family_id, 'product_item_status' => 'published']);
        PosItem::factory()->create(['product_item_id' => $inStock->product_item_id, 'pos_item_qty_on_hand' => 3, 'pos_item_is_active' => true]);

        $response = $this->get('/portal/dashboard')->assertSee('Failed')->assertSee('4 min ago');

        $this->assertSame(['out' => 1, 'images' => 1, 'uncategorized' => 1], $response->viewData('attention'));
        $this->assertSame(1, $response->viewData('sync')['live']);

        $inStock->family->setMeta('image', 'assets/img/logo.png');
        $this->assertSame(0, $this->get('/portal/dashboard')->viewData('attention')['images']);
    }
}
