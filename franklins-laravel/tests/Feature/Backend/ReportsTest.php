<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportType;
use App\Models\Brand;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Admin\DashboardStats;
use App\Services\Admin\Reports\Report;
use App\Services\Admin\Reports\ReportPeriod;
use App\Services\Admin\Reports\ReportTable;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\OrderWorkflow;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The reports of the Admin Panel (P481–P487). */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday, 2:30 PM in the store (UTC-6).
        $this->travelTo('2026-12-22 20:30:00');
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin, 'admin');
    }

    private function family(string $name, array $attributes = []): ProductFamily
    {
        $family = ProductFamily::factory()->create(['product_family_name' => $name] + $attributes);
        ProductItem::factory()->create(['product_family_id' => $family->getKey()]);

        return $family;
    }

    /**
     * An order with its lines and payment.
     *
     * @param  list<array{0: float, 1?: float, 2?: ProductFamily|null}>  $lines  price, discount, product
     */
    private function order(string $placed, array $lines = [[100]], array $attributes = [], float $fee = 0): Order
    {
        $gross = array_sum(array_column($lines, 0));
        $discount = array_sum(array_column($lines, 1));
        $taxes = array_map(fn ($line) => round(($line[0] - ($line[1] ?? 0)) * 0.0975, 2), $lines);
        $total = $gross - $discount + $fee + array_sum($taxes);
        $order = Order::factory()->create($attributes + [
            'order_placed_at' => $placed, 'order_subtotal' => $gross, 'order_discount_total' => $discount,
            'order_delivery_fee' => $fee, 'order_tax_total' => array_sum($taxes), 'order_total' => $total,
        ]);
        foreach ($lines as $i => $line) {
            $family = $line[2] ?? null;
            $order->items()->create([
                'product_item_id' => $family?->items()->first()->getKey(), 'department_id' => $family?->department_id, 'category_id' => $family?->category_id, 'brand_id' => $family?->brand_id,
                'order_item_name' => $family?->product_family_name ?? 'House Red', 'order_item_size_label' => '750 ml', 'order_item_unit_price' => $line[0], 'order_item_regular_price' => $line[0],
                'order_item_quantity' => 1, 'order_item_line_total' => $line[0], 'order_item_discount_amount' => $line[1] ?? 0, 'order_item_tax_rate' => 0.0975, 'order_item_tax_amount' => $taxes[$i],
            ]);
        }
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::Pending, 'payment_amount' => $total]);

        return $order;
    }

    private function report(string $type, array $query = []): Report
    {
        return $this->get(route('admin.reports.show', ['report' => $type] + $query))->assertOk()->viewData('report');
    }

    /** @return array<string, string> label => value */
    private function cards(Report $report): array
    {
        return array_column($report->cards, 'value', 'label');
    }

    /** The rows that are not empty, by the first column. */
    private function rows(ReportTable $table, string $figure): array
    {
        return array_filter(collect([...$table->rows])->pluck($figure, array_key_first($table->columns))->all());
    }

    private function csv(string $address): array
    {
        $content = $this->get($address)->assertOk()->assertDownload()->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $content);

        return array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\n", trim(substr($content, 3))));
    }

    /** Takes a new pickup order through every step. */
    private function complete(Order $order): Order
    {
        foreach ([OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::Completed] as $status) {
            app(OrderWorkflow::class)->advance($order, $status, $this->admin, idChecked: true);
        }

        return $order;
    }

    public function test_who_may_open_and_export_reports(): void
    {
        $this->get('/portal/reports')->assertRedirect('/portal/reports/sales');
        $this->get('/portal/reports/nonsense')->assertNotFound();
        foreach (ReportType::cases() as $report) {
            $this->get("/portal/reports/{$report->value}")->assertOk()->assertSee($report->label().' report')->assertSee('Export CSV');
            $this->get("/portal/reports/{$report->value}/export")->assertOk()->assertDownload();
        }

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        foreach (ReportType::cases() as $report) {
            $page = $this->get("/portal/reports/{$report->value}");
            in_array($report, [ReportType::Payments, ReportType::DoorDash], true) ? $page->assertForbidden() : $page->assertOk()->assertDontSee('Export CSV')->assertDontSee('/portal/reports/payments');
            $this->get("/portal/reports/{$report->value}/export")->assertForbidden();
        }
        $this->get('/portal/orders/export')->assertForbidden();

        $this->app['auth']->guard('admin')->logout();
        $this->get('/portal/reports/sales')->assertRedirect(route('admin.login'));
        $this->get('/portal/reports/sales/export')->assertRedirect(route('admin.login'));
    }

    public function test_sales_leave_out_cancelled_and_refunded_orders_and_agree_with_the_dashboard(): void
    {
        $this->order('2026-12-22 16:00:00', [[100, 10], [20]], fee: 5, attributes: ['order_fulfilment' => 'delivery']);
        $this->order('2026-12-10 16:00:00', [[50]]);
        $this->order('2026-12-10 17:00:00', attributes: ['order_status' => OrderStatus::Cancelled]);
        $this->order('2026-12-10 18:00:00', attributes: ['order_status' => OrderStatus::Refunded]);
        $this->order('2026-11-10 16:00:00', [[80]]); // the 30 days before

        $report = $this->report('sales');
        // 110 + 50; tax 8.78 + 1.95 + 4.88
        $this->assertSame(['Net sales' => '$160.00', 'Online sales' => '$180.61', 'Orders' => '2', 'Average order' => '$90.31'], $this->cards($report));
        $this->assertSame('+100.0%', $report->cards[0]['delta']);
        $this->assertSame(['gross' => 17000, 'discount' => 1000, 'net' => 16000, 'fees' => 500, 'tax' => 1561], array_intersect_key($report->tables[0]->totals, array_flip(['gross', 'discount', 'net', 'fees', 'tax'])));
        $this->assertSame(['Thu, Dec 10, 2026' => 5000, 'Tue, Dec 22, 2026' => 11000], $this->rows($report->tables[0], 'net'));
        $this->assertCount(30, $report->tables[0]->rows);

        $dashboard = app(DashboardStats::class)->all(sales: true, products: false)['ranges'];
        foreach (['today' => 'today', '7d' => 'week', '30d' => 'month'] as $period => $range) {
            $cards = collect($this->report('sales', ['period' => $period])->cards)->keyBy('label');
            foreach (['Online sales' => 'sales', 'Orders' => 'orders', 'Average order' => 'aov'] as $label => $key) {
                $this->assertSame([$dashboard[$range][$key]['value'], $dashboard[$range][$key]['delta']], [$cards[$label]['value'], $cards[$label]['delta']], "{$period} {$label}");
            }
        }

        $this->assertSame('$110.00', $this->cards($this->report('sales', ['type' => 'delivery']))['Net sales']);
    }

    public function test_days_are_the_stores_days_also_when_the_clock_changes(): void
    {
        $this->order('2026-12-22 05:59:59', [[10]]); // 11:59 PM on the 21st
        $this->order('2026-12-22 06:00:00', [[20]]); // midnight
        $this->assertSame(['Mon, Dec 21, 2026' => 1000, 'Tue, Dec 22, 2026' => 2000], $this->rows($this->report('sales', ['period' => '7d'])->tables[0], 'net'));
        $this->assertSame('$20.00', $this->cards($this->report('sales', ['period' => 'today']))['Net sales']);

        // Clocks go back on November 1, 2026: that day starts at 05:00 UTC and ends at 06:00 UTC, 25 hours later.
        $this->order('2026-11-01 04:59:00', [[1]]);
        $this->order('2026-11-01 05:00:00', [[2]]);
        $this->order('2026-11-02 05:59:00', [[3]]);
        $this->order('2026-11-02 06:00:00', [[4]]);
        $table = $this->report('sales', ['period' => 'custom', 'from' => '2026-10-31', 'to' => '2026-11-02'])->tables[0];
        $this->assertSame(['Sat, Oct 31, 2026' => 100, 'Sun, Nov 1, 2026' => 500, 'Mon, Nov 2, 2026' => 400], $this->rows($table, 'net'));
        $this->assertCount(3, $table->rows);
    }

    public function test_periods_and_what_they_are_compared_with(): void
    {
        $describe = fn (ReportPeriod $p) => [$p->first->format('Y-m-d H:i'), $p->until->format('Y-m-d H:i'), $p->previousFirst->format('Y-m-d H:i'), $p->previousUntil->format('Y-m-d H:i'), $p->unit()];

        $this->assertSame(['2026-12-22 00:00', '2026-12-23 00:00', '2026-12-15 00:00', '2026-12-15 14:30', 'day'], $describe(ReportPeriod::make('today')));
        $this->assertSame(['2026-12-21 00:00', '2026-12-22 00:00', '2026-12-14 00:00', '2026-12-15 00:00', 'day'], $describe(ReportPeriod::make('yesterday')));
        $this->assertSame(['2026-12-01 00:00', '2026-12-23 00:00', '2026-11-01 00:00', '2026-11-22 14:30', 'day'], $describe(ReportPeriod::make('month')));
        $this->assertSame(['2026-11-01 00:00', '2026-12-01 00:00', '2026-10-01 00:00', '2026-11-01 00:00', 'day'], $describe(ReportPeriod::make('last_month')));
        $this->assertSame(['2026-01-01 00:00', '2026-12-23 00:00', '2025-01-01 00:00', '2025-12-22 14:30', 'month'], $describe(ReportPeriod::make('year')));
        $this->assertSame(['2026-03-01 00:00', '2026-05-01 00:00', '2025-12-30 00:00', '2026-03-01 00:00', 'week'], $describe(ReportPeriod::make('custom', '2026-03-01', '2026-04-30')));

        // Dates the wrong way round, one date, no usable date, and a year typed wrong.
        $this->assertSame('Mar 1 – 9, 2026', ReportPeriod::make('custom', '2026-03-09', '2026-03-01')->label());
        $this->assertSame('Dec 20 – 22, 2026', ReportPeriod::make('custom', '2026-12-20')->label());
        $this->assertSame('30d', ReportPeriod::make('custom', '2026-02-31', 'x')->choice);
        $this->assertSame('30d', ReportPeriod::make('nonsense')->choice);
        $this->assertCount(121, ReportPeriod::make('custom', '0001-01-01', '2026-12-22')->buckets());

        // Weeks start on Sunday; the first and last are cut off by the period.
        $weeks = array_values(ReportPeriod::make('custom', '2026-03-04', '2026-04-30')->buckets());
        $this->assertSame(['Mar 4 – 7, 2026', '2026-03-08 to 2026-03-14', 'Apr 26 – 30, 2026'], [$weeks[0]['title'], $weeks[1]['iso'], end($weeks)['title']]);
    }

    public function test_product_sales_add_up_to_the_sales_report(): void
    {
        $wine = Department::factory()->create(['department_name' => 'Fine Wine']);
        $beer = Department::factory()->create(['department_name' => 'Craft Beer']);
        $brand = Brand::factory()->create(['brand_name' => 'Hilltop']);
        $red = $this->family('Hilltop Red', ['department_id' => $wine, 'brand_id' => $brand]);
        $ale = $this->family('Barn Ale', ['department_id' => $beer, 'brand_id' => null]);
        $this->order('2026-12-20 18:00:00', [[60, 6, $red], [15, 0, $ale]]);
        $this->order('2026-12-21 18:00:00', [[60, 0, $red]]);
        $this->order('2026-12-21 18:00:00', [[8]]); // deleted from the catalog since
        $this->order('2026-12-21 18:00:00', [[60, 0, $red]], ['order_status' => OrderStatus::Cancelled]);

        $report = $this->report('products');
        $this->assertSame($this->report('sales')->tables[0]->totals['net'], $report->tables[0]->totals['net']);
        $this->assertSame(['Hilltop Red' => 11400, 'Barn Ale' => 1500, 'House Red' => 800], $this->rows($report->tables[0], 'net'));
        $this->assertSame(['Net sales' => '$137.00', 'Units sold' => '4', 'Gross sales' => '$143.00', 'Discounts' => '$6.00'], $this->cards($report));
        $this->get('/portal/reports/products')->assertSee(route('admin.products.show', $red));

        // Moving the product later doesn't move what was sold.
        $red->update(['department_id' => $beer->getKey()]);
        $this->assertSame(['Fine Wine' => 11400, 'Craft Beer' => 1500, 'No department' => 800], $this->rows($this->report('products', ['group' => 'department'])->tables[0], 'net'));
        $this->assertSame(['Hilltop' => 11400, 'No brand' => 2300], $this->rows($this->report('products', ['group' => 'brand'])->tables[0], 'net'));
        $this->assertSame(13700, $this->report('products', ['group' => 'category'])->tables[0]->totals['net']);

        $this->assertSame(['Hilltop Red' => 2], $this->rows($this->report('products', ['department' => $wine->getKey()])->tables[0], 'units'));
        $this->assertSame([], $this->rows($this->report('products', ['department' => $beer->getKey(), 'brand' => $brand->getKey()])->tables[0], 'units'));
        $this->assertSame(['Barn Ale', 'Hilltop Red', 'House Red'], array_keys($this->rows($this->report('products', ['sort' => 'name', 'dir' => 'asc'])->tables[0], 'net')));
        $this->assertSame(['Hilltop Red', 'Barn Ale', 'House Red'], array_keys($this->rows($this->report('products', ['sort' => 'id; DROP TABLE orders'])->tables[0], 'net')));
    }

    public function test_product_pages_keep_the_filters_and_the_file_has_every_row(): void
    {
        $lines = [];
        for ($i = 1; $i <= 30; $i++) {
            $lines[] = [$i, 0, $this->family('Wine '.$i)];
        }
        $this->order('2026-12-21 18:00:00', $lines);

        $table = $this->report('products', ['period' => '7d', 'page' => 2])->tables[0];
        $this->assertCount(5, $table->rows);
        $this->assertSame(30, $table->pages()->total());
        $this->assertStringContainsString('period=7d', $table->pages()->url(1));

        $csv = $this->csv('/portal/reports/products/export?period=7d&page=2&sort=net');
        $this->assertCount(32, $csv);
        $this->assertSame(['Wine 30', '750 ml', '1', '1', '30.00', '0.00', '30.00'], $csv[1]);
        $this->assertSame(['Total', '', '1', '30', '465.00', '0.00', '465.00'], $csv[31]);
    }

    public function test_the_orders_report(): void
    {
        $workflow = app(OrderWorkflow::class);
        $asap = $this->order('2026-12-22 19:00:00'); // 90 minutes ago, 1 PM
        $this->complete($asap);
        $this->complete($this->order('2026-12-21 19:00:00', attributes: ['order_scheduled_for' => '2026-12-22 20:00:00', 'order_tip_amount' => 4.25]));
        $workflow->cancel($this->order('2026-12-22 19:10:00', attributes: ['order_tip_amount' => 9]), $this->admin, 'Out of stock');
        $workflow->cancel($this->order('2026-12-22 19:20:00'), $this->admin, 'out of stock ');
        $delivery = $this->order('2026-12-22 20:00:00', attributes: ['order_fulfilment' => 'delivery']);
        foreach ([OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery] as $status) {
            $workflow->advance($delivery, $status, $this->admin);
        }
        $workflow->failDelivery($delivery, $this->admin, 'Nobody home');

        $report = $this->report('orders');
        $this->assertSame(['Orders placed' => '5', 'Cancelled' => '40%', 'Failed deliveries' => '1', 'Time to complete' => '1 hr 30 min'], $this->cards($report));
        [$days, $statuses, $methods, $reasons] = $report->tables;
        $this->assertSame(['placed' => 5, 'pickup' => 4, 'delivery' => 1, 'open' => 1, 'completed' => 2, 'cancelled' => 2, 'refunded' => 0, 'tips' => 425], $days->totals);
        $this->assertSame(['Delivery failed' => 1, 'Completed' => 2, 'Cancelled' => 2], $this->rows($statuses, 'orders'));
        $this->assertSame(['Not chosen' => 1], $this->rows($methods, 'orders'));
        $this->assertSame([['Out of stock', 'Cancelled', 2], ['Nobody home', 'Delivery failed', 1]], array_map(fn ($r) => [$r['reason'], $r['what'], $r['times']], $reasons->rows));
        $this->assertSame(['Tuesday · 4', 'Monday · 1'], [$report->charts[0]['points'][2]['title'], $report->charts[0]['points'][1]['title']]);
        $this->assertSame('1 PM to 2 PM · 4', $report->charts[1]['points'][13]['title']);

        // Before the status existed, a failed delivery went straight back to Ready for pickup.
        $delivery->statusChanges()->where('order_status_change_to', 'delivery_failed')->update(['order_status_change_to' => 'ready_for_pickup', 'order_status_change_note' => 'Delivery failed: Nobody home']);
        $old = $this->report('orders');
        $this->assertSame(['1', 'Nobody home'], [$this->cards($old)['Failed deliveries'], $old->tables[3]->rows[1]['reason']]);

        // The numbers open the same orders in the list.
        $link = collect($statuses->rows)->firstWhere('status', 'Cancelled')['urls']['orders'];
        $this->assertSame(2, $this->get($link)->assertOk()->viewData('orders')->total());
        $this->assertCount(3, $this->report('orders', ['type' => 'pickup'])->tables);
    }

    public function test_payments_count_when_the_money_moved(): void
    {
        $this->order('2026-12-20 18:00:00', [[40]]); // still open
        $this->travelTo('2026-11-28 20:00:00');
        $sold = $this->complete($this->order('2026-11-27 18:00:00', [[100, 20]]));
        $this->travelTo('2026-12-22 20:30:00');
        $this->complete($this->order('2026-12-21 18:00:00', [[50]]));
        app(OrderWorkflow::class)->refund($sold, $this->admin);

        $december = $this->report('payments', ['period' => 'month']);
        $this->assertSame(['Collected' => '$54.88', 'Refunded' => '$87.80', 'Tax in collected orders' => '$4.88', 'Still to collect' => '$43.90'], $this->cards($december));
        $this->assertSame(['orders' => 1, 'net' => 5000, 'fees' => 0, 'tax' => 488, 'tips' => 0, 'collected' => 5488, 'refunded' => 8780, 'refunded_tax' => 780, 'kept' => -3292], $december->tables[0]->totals);
        $this->get('/portal/reports/payments?period=month')->assertSee('−$32.92');

        // The sale stays in the month it was paid in.
        $november = $this->report('payments', ['period' => 'last_month']);
        $this->assertSame([8780, 0], [$november->tables[0]->totals['collected'], $november->tables[0]->totals['refunded']]);
        $this->assertSame([['rate' => 9.75, 'net' => 8000, 'tax' => 780]], $november->tables[1]->rows);
    }

    public function test_the_coupons_report(): void
    {
        $code = Coupon::factory()->create(['coupon_code' => 'HOLIDAY']);
        $use = fn (Order $order, string $name, float $off, bool $free = false) => $order->appliedCoupons()->create([
            'coupon_id' => $name === 'HOLIDAY' ? $code->getKey() : null, 'order_applied_coupon_code' => $name, 'order_applied_coupon_discount_type' => 2,
            'order_applied_coupon_discount_value' => 10, 'order_applied_coupon_discount_amount' => $off, 'order_applied_coupon_free_delivery' => $free,
        ]);
        $both = $this->order('2026-12-20 18:00:00', [[100, 10]]);
        $use($both, 'HOLIDAY', 10);
        $use($both, 'FREE', 0, true);
        $use($this->order('2026-12-21 18:00:00', [[50, 5]]), 'HOLIDAY', 5);
        $use($this->order('2026-12-21 18:00:00', [[70]]), 'OLD', 0); // gave nothing after the order was edited
        $use($this->order('2026-12-21 18:00:00', [[60, 6]], ['order_status' => OrderStatus::Cancelled]), 'HOLIDAY', 6);

        $report = $this->report('coupons');
        $this->assertSame(['Orders with a code' => '2', 'Net sales with a code' => '$135.00', 'Discount given' => '$15.00', 'Free deliveries' => '1'], $this->cards($report));
        $this->assertSame('66.7% of all orders', $report->cards[0]['note']);
        $this->assertSame(['HOLIDAY' => 13500, 'FREE' => 9000], $this->rows($report->tables[0], 'sales'));
        $this->get('/portal/reports/coupons')->assertSee(route('admin.coupons.show', $code));
    }

    public function test_the_page_answers_its_script_with_the_parts_to_draw(): void
    {
        $this->order('2026-12-21 18:00:00', [[12.5]]);

        $body = $this->getJson('/portal/reports/sales?period=7d')->assertOk()->json();
        $this->assertStringContainsString('$12.50', $body['list']);
        $this->assertStringContainsString('/portal/reports/products?period=7d', html_entity_decode($body['tabs']));
        $this->assertStringNotContainsString('<html', $body['list']);
    }

    public function test_a_report_without_orders(): void
    {
        foreach (ReportType::cases() as $report) {
            $this->get("/portal/reports/{$report->value}?period=today")->assertOk()->assertSee('Nothing in this period');
        }
    }

    public function test_the_number_of_queries_does_not_grow_with_the_orders(): void
    {
        $count = function (string $report): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->report($report);

            return count(DB::getQueryLog());
        };
        $red = $this->family('Red');
        $this->order('2026-12-21 18:00:00', [[10, 0, $red]]);
        $this->report('sales');
        $few = array_map(fn ($r) => $count($r->value), ReportType::cases());
        for ($i = 0; $i < 12; $i++) {
            $this->order("2026-12-{$this->day($i)} 18:00:00", [[10, 0, $this->family("Wine {$i}")], [5, 0, $red]]);
        }
        $this->assertSame($few, array_map(fn ($r) => $count($r->value), ReportType::cases()));
    }

    private function day(int $i): string
    {
        return str_pad((string) ($i + 5), 2, '0', STR_PAD_LEFT);
    }

    public function test_the_orders_list_can_be_exported_with_its_filters(): void
    {
        $this->order('2026-12-22 05:30:00', [[30, 3]], ['order_number' => 100001, 'order_first_name' => '=HYPERLINK("x")', 'order_last_name' => 'Hill', 'order_email' => 'a@example.com', 'order_phone' => '+16155550104']);
        $this->order('2026-12-21 18:00:00', attributes: ['order_number' => 100002, 'order_status' => OrderStatus::Cancelled]);

        $this->get('/portal/orders?status=new')->assertSee('/portal/orders/export?status=new');
        $csv = $this->csv('/portal/orders/export?status=new');
        $this->assertCount(2, $csv);
        $this->assertSame(['100001', '2026-12-21 23:30', 'New', 'Pickup', '', '\'=HYPERLINK("x") Hill', 'a@example.com', '(615) 555-0104', 'Pay at pickup', '1', '30.00', '3.00', '0.00', '2.63', '0.00', '29.63'], $csv[1]);
        $this->assertCount(3, $this->csv('/portal/orders/export'));
    }

    public function test_editing_an_order_keeps_the_details_the_reports_need(): void
    {
        $family = $this->family('Barn Ale', ['brand_id' => Brand::factory(), 'product_family_status' => ProductStatus::Published]);
        $family->items()->update(['product_item_status' => ProductStatus::Published]);
        $pos = PosItem::factory()->create(['product_item_id' => $family->items()->first()->getKey(), 'pos_item_price' => 20, 'pos_item_qty_on_hand' => 9]);
        $order = $this->order('2026-12-22 19:00:00', [[30, 0]]);
        $line = $order->items()->first();
        $line->update(['pos_item_id' => PosItem::factory()->create()->getKey()]);
        Coupon::factory()->create(['coupon_code' => 'TEN', 'coupon_discount_type' => 1, 'coupon_amount' => 10]);

        $form = ['version' => OrderEditor::version($order->fresh()), 'items' => [$line->getKey() => 1], 'new_items' => [$pos->product_item_id => 1], 'fulfilment' => 'pickup',
            'first_name' => 'Sam', 'last_name' => 'Hill', 'email' => 'sam@example.com', 'phone' => '+16155550104', 'pickup_slot' => 'asap', 'delivery_slot' => 'asap', 'billing_same' => '1', 'new_coupons' => ['TEN']];
        $this->putJson(route('admin.orders.edit.update', $order), $form)->assertJsonMissingValidationErrors()->assertOk();

        $order->refresh();
        $added = $order->items()->where('pos_item_id', $pos->getKey())->sole();
        $this->assertSame([$family->department_id, $family->category_id, $family->brand_id], [$added->department_id, $added->category_id, $added->brand_id]);
        $this->assertSame(Money::toCents($order->order_discount_total), Money::toCents($order->items()->sum('order_item_discount_amount')));
        $this->assertSame('5.00', $order->order_discount_total);
    }
}
