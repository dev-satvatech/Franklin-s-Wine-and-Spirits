<?php

namespace Tests\Feature\Database;

use App\Models\Brand;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/** The migration that gives old order lines their discount, department, category and brand (P482). */
class OrderItemReportDetailsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_old_order_lines_get_their_catalog_and_discount(): void
    {
        $migration = require database_path('migrations/2026_12_25_100000_add_report_details_to_order_items.php');
        $migration->down();

        $family = ProductFamily::factory()->create(['brand_id' => Brand::factory()]);
        $pos = PosItem::factory()->count(3)->create(['product_item_id' => ProductItem::factory()->create(['product_family_id' => $family->getKey()])]);
        $order = function (float $discount, array $copied) use ($pos): Order {
            $order = Order::factory()->create(['order_subtotal' => 100, 'order_discount_total' => $discount]);
            foreach ([50, 30, 20] as $i => $price) {
                $order->items()->create(['pos_item_id' => $pos[$i]->getKey(), 'product_item_id' => $pos[$i]->product_item_id, 'order_item_name' => 'Red', 'order_item_unit_price' => $price, 'order_item_regular_price' => $price, 'order_item_quantity' => 1, 'order_item_line_total' => $price]);
            }
            if ($copied !== []) {
                $order->appliedCoupons()->create(['order_applied_coupon_code' => 'SAVE', 'order_applied_coupon_discount_type' => 2, 'order_applied_coupon_discount_value' => 5, 'order_applied_coupon_discount_amount' => $discount, 'order_applied_coupon_snapshot' => [
                    'lines' => array_map(fn ($i, $off) => ['pos_item_id' => $pos[$i]->getKey(), 'discount' => $off], array_keys($copied), $copied),
                ]]);
            }

            return $order;
        };
        $copied = $order(5, [1 => '5.00']);
        $edited = $order(10.01, [1 => '5.00']); // changed after the copy was made
        $none = $order(0, []);
        $deleted = $order(0, []);
        $deleted->items()->update(['product_item_id' => null]);

        $migration->up();

        $discounts = fn (Order $order) => $order->items()->orderBy('order_item_id')->pluck('order_item_discount_amount')->all();
        $this->assertSame(['0.00', '5.00', '0.00'], $discounts($copied));
        $this->assertSame(['5.01', '3.00', '2.00'], $discounts($edited));
        $this->assertSame(['0.00', '0.00', '0.00'], $discounts($none));

        $line = $none->items()->first();
        $this->assertSame([$family->department_id, $family->category_id, $family->brand_id], [$line->department_id, $line->category_id, $line->brand_id]);
        $this->assertNull($deleted->items()->first()->department_id);
    }
}
