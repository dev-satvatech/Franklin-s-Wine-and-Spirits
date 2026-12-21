<?php

namespace Database\Seeders;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\ProductItem;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Eight test coupons, one per scenario. Codes start with "TEST" so they are easy to spot and
 * remove. Product lists hold product item IDs and product type lists hold department slugs;
 * both are provisional until decision D044 is answered. Coupon checkout rules are not built yet
 * (D019), so these only exercise the table and the Coupon model helpers.
 */
class CouponSeeder extends Seeder
{
    use SeedsDummyData;

    public function run(): void
    {
        if (! $this->guardDummyData()) {
            return;
        }

        $itemIds = ProductItem::whereIn('product_item_gtin', ProductSeeder::testGtins())
            ->orderBy('product_item_gtin')
            ->pluck('product_item_id')
            ->all();

        if (count($itemIds) < 6) {
            $this->command?->warn('CouponSeeder: run ProductSeeder first; product-specific coupons need test products.');
        }

        $base = [
            'coupon_discount_type' => CouponDiscountType::Percentage,
            'coupon_amount' => 0,
            'coupon_allow_free_delivery' => false,
            'coupon_expiry_date' => null,
            'coupon_minimum_spend' => 0,
            'coupon_maximum_spend' => null,
            'coupon_individual_use' => false,
            'coupon_products' => null,
            'coupon_exclude_products' => null,
            'coupon_product_type' => null,
            'coupon_exclude_product_type' => null,
            'coupon_usage_limit' => 0,
            'coupon_usage_limit_product' => 0,
            'coupon_usage_per_user' => 0,
            'coupon_status' => CouponStatus::Active,
        ];

        $note = self::DUMMY_NOTE;
        $coupons = [
            'TEST10PERCENT' => ['coupon_description' => "{$note} 10% off the order.", 'coupon_amount' => 10],
            'TEST5OFF' => ['coupon_description' => "{$note} \$5 off the order.", 'coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => 5],
            'TESTFREEDELIVERY' => ['coupon_description' => "{$note} Free delivery, no discount.", 'coupon_allow_free_delivery' => true],
            'TESTMIN50' => ['coupon_description' => "{$note} \$10 off orders of \$50 or more.", 'coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => 10, 'coupon_minimum_spend' => 50],
            'TESTMAX200' => ['coupon_description' => "{$note} 15% off orders up to \$200.", 'coupon_amount' => 15, 'coupon_maximum_spend' => 200],
            'TESTPRODUCTS' => ['coupon_description' => "{$note} 20% off selected test products only.", 'coupon_amount' => 20, 'coupon_products' => implode(',', array_slice($itemIds, 0, 3)), 'coupon_product_type' => 'spirits'],
            'TESTEXCLUDE' => [
                'coupon_description' => "{$note} \$3 off, except selected test products and THC. Expired.",
                'coupon_discount_type' => CouponDiscountType::Fixed,
                'coupon_amount' => 3,
                'coupon_exclude_products' => implode(',', array_slice($itemIds, 3, 3)),
                'coupon_exclude_product_type' => 'thc',
                'coupon_expiry_date' => '2026-01-31',
                'coupon_status' => CouponStatus::Expired,
            ],
            'TESTSOLO' => [
                'coupon_description' => "{$note} 25% off, cannot be combined, 100 uses in total, once per customer, up to 2 of each product. Inactive.",
                'coupon_amount' => 25,
                'coupon_individual_use' => true,
                'coupon_usage_limit' => 100,
                'coupon_usage_limit_product' => 2,
                'coupon_usage_per_user' => 1,
                'coupon_expiry_date' => '2027-12-31',
                'coupon_status' => CouponStatus::Inactive,
            ],
        ];

        DB::transaction(function () use ($coupons, $base) {
            foreach ($coupons as $code => $values) {
                // coupon_used is left out on purpose, so a rerun never resets a real usage count.
                Coupon::updateOrCreate(['coupon_code' => $code], array_merge($base, $values));
            }
        });
    }
}
