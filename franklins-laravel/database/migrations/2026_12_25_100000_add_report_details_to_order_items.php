<?php

use App\Support\Money;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * For the reports: each order line keeps its share of the promo code discount and where the product stood in the catalog when it
 * was sold, so moving a product later doesn't move its past sales. Indexes for the days the reports ask for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('order_item_discount_amount', 10, 2)->default(0)->after('order_item_line_total')->comment('this line\'s share of the promo codes');
            $table->foreignId('department_id')->nullable()->after('product_item_id')->comment('when it was sold')->constrained('departments', 'department_id')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->after('department_id')->comment('when it was sold')->constrained('categories', 'category_id')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->after('category_id')->comment('when it was sold')->constrained('brands', 'brand_id')->nullOnDelete();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->index('order_placed_at'));
        Schema::table('payments', fn (Blueprint $table) => $table->index('payment_paid_at'));
        Schema::table('order_status_changes', fn (Blueprint $table) => $table->index(['order_status_change_to', 'order_status_change_created_at'], 'order_status_changes_to_created_index'));

        $this->fillCatalog();
        $this->fillDiscounts();
    }

    /** Lines sold before today: where the product stands now. */
    private function fillCatalog(): void
    {
        foreach (['department_id', 'category_id', 'brand_id'] as $column) {
            DB::table('order_items')->whereNotNull('product_item_id')->update([
                $column => DB::raw("(SELECT product_families.{$column} FROM product_items JOIN product_families ON product_families.product_family_id = product_items.product_family_id WHERE product_items.product_item_id = order_items.product_item_id)"),
            ]);
        }
    }

    /**
     * The copy of each promo code on the order says what it took off every line. Editing an order did not refresh that copy, so when it
     * doesn't add up to the order's discount, the discount is shared over the lines by price.
     */
    private function fillDiscounts(): void
    {
        DB::table('orders')->where('order_discount_total', '>', 0)->select('order_id', 'order_discount_total')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                $discount = Money::toCents($order->order_discount_total);
                $lines = DB::table('order_items')->where('order_id', $order->order_id)->orderBy('order_item_id')->get(['order_item_id', 'pos_item_id', 'order_item_line_total']);
                $prices = $lines->mapWithKeys(fn ($line) => [$line->order_item_id => Money::toCents($line->order_item_line_total)])->all();

                foreach ($this->fromCopies($order->order_id, $lines, $prices, $discount) ?? $this->byPrice($prices, $discount) as $id => $cents) {
                    DB::table('order_items')->where('order_item_id', $id)->update(['order_item_discount_amount' => Money::toDecimal($cents)]);
                }
            }
        }, 'order_id');
    }

    /** @return array<int, int>|null order_item_id => cents; null when the copies don't match the order */
    private function fromCopies(int $orderId, $lines, array $prices, int $discount): ?array
    {
        $byPosItem = $lines->whereNotNull('pos_item_id')->pluck('order_item_id', 'pos_item_id');
        $shares = array_fill_keys(array_keys($prices), 0);

        foreach (DB::table('order_applied_coupons')->where('order_id', $orderId)->pluck('order_applied_coupon_snapshot') as $snapshot) {
            foreach (json_decode($snapshot ?? '', true)['lines'] ?? [] as $line) {
                $id = $byPosItem[$line['pos_item_id'] ?? 0] ?? null;
                if ($id === null) {
                    return null;
                }
                $shares[$id] += Money::toCents($line['discount'] ?? 0);
            }
        }
        foreach ($shares as $id => $cents) {
            if ($cents > $prices[$id]) {
                return null;
            }
        }

        return array_sum($shares) === $discount ? $shares : null;
    }

    /** @return array<int, int> order_item_id => cents, adding up to the discount exactly */
    private function byPrice(array $prices, int $discount): array
    {
        $priceLeft = array_sum($prices);
        $discountLeft = min($discount, $priceLeft);
        $shares = [];
        foreach ($prices as $id => $price) {
            $shares[$id] = $priceLeft > 0 ? (int) round($discountLeft * $price / $priceLeft) : 0;
            $priceLeft -= $price;
            $discountLeft -= $shares[$id];
        }

        return $shares;
    }

    public function down(): void
    {
        Schema::table('order_status_changes', fn (Blueprint $table) => $table->dropIndex('order_status_changes_to_created_index'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex(['payment_paid_at']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['order_placed_at']));
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('brand_id');
            $table->dropColumn('order_item_discount_amount');
        });
    }
};
