<?php

namespace Tests\Feature\Database;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderAppliedCoupon;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CouponAndWishlistTest extends TestCase
{
    use RefreshDatabase;

    private function wishlist(mixed $params): Wishlist
    {
        return Wishlist::create([
            'user_id' => User::factory()->create()->id,
            'product_item_id' => ProductItem::factory()->create()->product_item_id,
            'wishlist_url_params' => $params,
        ])->fresh();
    }

    public function test_wishlist_url_params_can_be_an_object(): void
    {
        $wishlist = $this->wishlist(['size' => '750ml', 'gift' => '1']);

        $this->assertSame(['size' => '750ml', 'gift' => '1'], $wishlist->wishlist_url_params);
        $this->assertSame('size=750ml&gift=1', $wishlist->urlQuery());
        $this->assertSame('https://shop.test/product/x?size=750ml&gift=1', $wishlist->urlWith('https://shop.test/product/x'));
    }

    public function test_wishlist_url_params_can_be_a_string(): void
    {
        $wishlist = $this->wishlist('?size=750ml&tags[]=gift&tags[]=red');

        $this->assertSame('?size=750ml&tags[]=gift&tags[]=red', $wishlist->wishlist_url_params);
        $this->assertSame(['size' => '750ml', 'tags' => ['gift', 'red']], $wishlist->urlParams());
        $this->assertSame('https://shop.test/p?a=1&size=750ml&tags[]=gift&tags[]=red', $wishlist->urlWith('https://shop.test/p?a=1'));
    }

    public function test_wishlist_url_params_may_be_null(): void
    {
        $wishlist = $this->wishlist(null);

        $this->assertNull($wishlist->wishlist_url_params);
        $this->assertSame('', $wishlist->urlQuery());
        $this->assertSame([], $wishlist->urlParams());
        $this->assertSame('https://shop.test/p', $wishlist->urlWith('https://shop.test/p'));
    }

    public function test_coupons_table_has_the_requested_columns_with_prefix(): void
    {
        $this->assertTrue(Schema::hasColumns('coupons', [
            'coupon_id', 'coupon_code', 'coupon_description', 'coupon_discount_type', 'coupon_amount',
            'coupon_allow_free_delivery', 'coupon_expiry_date', 'coupon_minimum_spend', 'coupon_maximum_spend',
            'coupon_individual_use', 'coupon_products', 'coupon_exclude_products', 'coupon_product_type',
            'coupon_exclude_product_type', 'coupon_usage_limit', 'coupon_usage_limit_product',
            'coupon_usage_per_user', 'coupon_used', 'coupon_status', 'coupon_created_at', 'coupon_updated_at',
        ]));
    }

    public function test_coupon_defaults_and_types(): void
    {
        $coupon = Coupon::factory()->create(['coupon_code' => 'SAVE10'])->fresh();

        $this->assertSame(CouponDiscountType::Percentage, $coupon->coupon_discount_type);
        $this->assertSame(CouponStatus::Active, $coupon->coupon_status);
        $this->assertSame('0.00', $coupon->coupon_minimum_spend);
        $this->assertNull($coupon->coupon_maximum_spend);
        $this->assertFalse($coupon->coupon_allow_free_delivery);
        $this->assertFalse($coupon->coupon_individual_use);
        $this->assertSame(0, $coupon->coupon_used);
        $this->assertTrue($coupon->isActive());
    }

    public function test_coupon_code_is_unique(): void
    {
        Coupon::factory()->create(['coupon_code' => 'SAVE10']);

        $this->expectException(QueryException::class);
        Coupon::factory()->create(['coupon_code' => 'SAVE10']);
    }

    public function test_expiry_spend_and_usage_checks(): void
    {
        $coupon = Coupon::factory()->create([
            'coupon_expiry_date' => '2026-12-31',
            'coupon_minimum_spend' => 40,
            'coupon_maximum_spend' => 200,
            'coupon_usage_limit' => 2,
            'coupon_used' => 1,
        ])->fresh();

        $this->assertFalse($coupon->isExpired(Carbon::parse('2026-12-31 23:00')));
        $this->assertTrue($coupon->isExpired(Carbon::parse('2027-01-01 00:01')));
        $this->assertFalse($coupon->allowsSpend('39.99'));
        $this->assertTrue($coupon->allowsSpend('40.00'));
        $this->assertFalse($coupon->allowsSpend('200.01'));
        $this->assertTrue($coupon->hasUsesLeft());

        $coupon->update(['coupon_used' => 2]);
        $this->assertFalse($coupon->hasUsesLeft());

        $unlimited = Coupon::factory()->create(['coupon_usage_limit' => 0, 'coupon_used' => 999])->fresh();
        $this->assertTrue($unlimited->hasUsesLeft());
        $this->assertFalse($unlimited->isExpired());
    }

    public function test_per_user_usage_counts_that_users_orders(): void
    {
        $coupon = Coupon::factory()->create(['coupon_usage_per_user' => 1]);
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->assertTrue($coupon->hasUsesLeftFor($user));

        $order = Order::factory()->create(['user_id' => $user->id]);
        OrderAppliedCoupon::create([
            'order_id' => $order->order_id,
            'coupon_id' => $coupon->coupon_id,
            'order_applied_coupon_code' => $coupon->coupon_code,
            'order_applied_coupon_discount_type' => CouponDiscountType::Percentage,
            'order_applied_coupon_discount_value' => 10,
            'order_applied_coupon_discount_amount' => '4.20',
        ]);

        $this->assertSame(1, $coupon->timesUsedBy($user));
        $this->assertFalse($coupon->hasUsesLeftFor($user));
        $this->assertTrue($coupon->hasUsesLeftFor($other));
    }

    public function test_product_lists_are_split_into_values(): void
    {
        $coupon = Coupon::factory()->create([
            'coupon_products' => '12, 15,,18 ',
            'coupon_exclude_products' => null,
            'coupon_product_type' => 'wine,spirits',
            'coupon_exclude_product_type' => ' ',
        ]);

        $this->assertSame(['12', '15', '18'], $coupon->productList());
        $this->assertSame([], $coupon->excludedProductList());
        $this->assertSame(['wine', 'spirits'], $coupon->productTypeList());
        $this->assertSame([], $coupon->excludedProductTypeList());
    }

    public function test_applied_coupon_links_to_coupon_and_survives_its_deletion(): void
    {
        $coupon = Coupon::factory()->create(['coupon_code' => 'FREESHIP', 'coupon_allow_free_delivery' => true]);
        $applied = OrderAppliedCoupon::create([
            'order_id' => Order::factory()->create()->order_id,
            'coupon_id' => $coupon->coupon_id,
            'order_applied_coupon_code' => 'FREESHIP',
            'order_applied_coupon_discount_type' => CouponDiscountType::Fixed,
            'order_applied_coupon_discount_value' => 0,
            'order_applied_coupon_free_delivery' => true,
            'order_applied_coupon_discount_amount' => '5.00',
        ]);

        $this->assertTrue($applied->coupon->is($coupon));
        $this->assertCount(1, $coupon->appliedCoupons);

        $coupon->delete();
        $applied->refresh();

        $this->assertNull($applied->coupon_id);
        $this->assertSame('FREESHIP', $applied->order_applied_coupon_code);
        $this->assertTrue($applied->order_applied_coupon_free_delivery);
    }
}
