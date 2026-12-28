<?php

namespace Tests\Feature\Frontend;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\ProductStatus;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Coupons\CouponOffers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Our Deals (/deals): products on sale and in stock, and the coupons that can be used today. */
class DealsPageTest extends TestCase
{
    use RefreshDatabase;

    private int $gtin = 83000000001;

    private Department $wine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wine = Department::factory()->create(['department_slug' => 'wine', 'department_name' => 'Wine', 'department_is_active' => true]);
    }

    /** @param array<string, mixed> $pos */
    private function product(string $name, array $pos = [], ProductStatus $status = ProductStatus::Published, ?Department $department = null): ProductItem
    {
        $family = ProductFamily::factory()->create([
            'department_id' => ($department ?? $this->wine)->department_id,
            'category_id' => null,
            'brand_id' => null,
            'product_family_name' => $name,
            'product_family_slug' => Str::slug($name),
            'product_family_status' => $status,
        ]);

        return $this->addSize($family, $pos);
    }

    /** @param array<string, mixed> $pos */
    private function addSize(ProductFamily $family, array $pos = []): ProductItem
    {
        $item = ProductItem::factory()->create([
            'product_family_id' => $family->product_family_id,
            'product_item_status' => ProductStatus::Published,
            'product_item_gtin' => '000'.$this->gtin++,
        ]);
        PosItem::factory()->create($pos + [
            'product_item_id' => $item->product_item_id,
            'pos_item_price' => 30,
            'pos_item_sale_price' => 24.99,
            'pos_item_qty_on_hand' => 5,
            'pos_item_is_active' => true,
        ]);

        return $item;
    }

    /** @return list<string> */
    private function names(string $html): array
    {
        preg_match_all('/class="product-card__name"[^>]*>\s*<a[^>]*>([^<]+)</', $html, $m);

        return $m[1];
    }

    /** @return list<string> */
    private function codes(string $html): array
    {
        preg_match_all('/data-coupon-code>([^<]+)</', $html, $m);

        return $m[1];
    }

    public function test_lists_only_products_on_sale_that_can_be_bought(): void
    {
        $closed = Department::factory()->create(['department_slug' => 'closed', 'department_is_active' => false]);
        $this->product('Real Sale');
        $this->product('No Sale', ['pos_item_sale_price' => null]);
        $this->product('Same Price', ['pos_item_sale_price' => 30]);
        $this->product('Sold Out Sale', ['pos_item_qty_on_hand' => 0]);
        $this->product('Inactive Sale', ['pos_item_is_active' => false]);
        $this->product('Draft Sale', status: ProductStatus::Draft);
        $this->product('Closed Department Sale', department: $closed);

        $html = $this->get('/deals')->assertOk()->assertDontSee('Products On Sale')->getContent();

        $this->assertSame(['Real Sale'], $this->names($html));
        $this->assertStringContainsString('href="'.route('product.show', 'real-sale').'"', $html);
        $this->assertStringContainsString('$24.99', $html);
        $this->assertStringContainsString('$30.00', $html);
    }

    public function test_a_sale_size_that_is_sold_out_does_not_list_the_product(): void
    {
        $soldOut = $this->product('Other Size In Stock', ['pos_item_qty_on_hand' => 0]);
        $this->addSize($soldOut->family, ['pos_item_sale_price' => null]);

        $this->assertSame([], $this->names($this->get('/deals')->assertOk()->getContent()));
    }

    public function test_products_are_paginated(): void
    {
        config(['shop.deals_per_page' => 2]);
        foreach (['Alpha', 'Bravo', 'Charlie'] as $name) {
            $this->product($name);
        }

        $first = $this->get('/deals')->assertOk()->getContent();
        $this->assertSame(['Alpha', 'Bravo'], $this->names($first));
        $this->assertStringContainsString('href="'.route('deals').'?page=2"', $first);
        $this->assertSame(['Charlie'], $this->names($this->get('/deals?page=2')->assertOk()->getContent()));
        $this->get('/deals?page=9')->assertRedirect(route('deals'));
        $this->get('/deals?page[]=x')->assertOk();
    }

    public function test_a_page_holds_fifteen_products(): void
    {
        foreach (range(1, 16) as $i) {
            $this->product("Deal {$i}");
        }

        $this->assertCount(15, $this->names($this->get('/deals')->assertOk()->getContent()));
        $this->assertCount(1, $this->names($this->get('/deals?page=2')->assertOk()->getContent()));
    }

    public function test_lists_only_coupons_that_can_be_used_today(): void
    {
        Coupon::factory()->create(['coupon_code' => 'OPEN']);
        Coupon::factory()->create(['coupon_code' => 'LASTDAY', 'coupon_expiry_date' => today()]);
        Coupon::factory()->create(['coupon_code' => 'PAST', 'coupon_expiry_date' => today()->subDay()]);
        Coupon::factory()->create(['coupon_code' => 'OFF', 'coupon_status' => CouponStatus::Inactive]);
        Coupon::factory()->create(['coupon_code' => 'ENDED', 'coupon_status' => CouponStatus::Expired]);
        Coupon::factory()->create(['coupon_code' => 'USEDUP', 'coupon_usage_limit' => 3, 'coupon_used' => 3]);
        Coupon::factory()->create(['coupon_code' => 'ONELEFT', 'coupon_usage_limit' => 3, 'coupon_used' => 2]);
        Coupon::factory()->create(['coupon_code' => 'NOTHING', 'coupon_amount' => 0]);
        Coupon::factory()->create(['coupon_code' => 'SHIPFREE', 'coupon_amount' => 0, 'coupon_allow_free_delivery' => true]);

        $html = $this->get('/deals')->assertOk()->getContent();

        // The one ending soonest comes first.
        $this->assertSame(['LASTDAY', 'OPEN', 'ONELEFT', 'SHIPFREE'], $this->codes($html));
        $this->assertSame(4, substr_count($html, 'data-copy-coupon'));
    }

    public function test_coupon_details_and_terms(): void
    {
        Coupon::factory()->create([
            'coupon_code' => 'FULL', 'coupon_description' => '<p>Holiday <b onclick="x()">offer</b></p><script>x</script>', 'coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => 10,
            'coupon_expiry_date' => '2099-12-31', 'coupon_minimum_spend' => 50, 'coupon_maximum_spend' => 200, 'coupon_individual_use' => true,
            'coupon_product_type' => 'wine', 'coupon_products' => '7', 'coupon_exclude_product_type' => 'gone',
            'coupon_usage_limit' => 100, 'coupon_usage_limit_product' => 2, 'coupon_usage_per_user' => 1,
        ]);

        $this->get('/deals')->assertOk()
            ->assertSee('$10.00 off')->assertSee('<div class="coupon__text rich-text"><p>Holiday <strong>offer</strong></p></div>', false)->assertSee('$50.00')->assertSee('December 31, 2099');

        $this->assertSame([
            'Valid only on Wine and selected products.',
            'Not valid on selected products.',
            'For orders of $200.00 or less.',
            'Applies to up to 2 of each product.',
            'One use per customer.',
            'Limited number of uses available.',
            'Can’t be combined with other codes.',
        ], app(CouponOffers::class)->available()[0]['terms']);
    }

    public function test_optional_coupon_details_are_left_out(): void
    {
        Coupon::factory()->create(['coupon_code' => 'PLAIN']);

        $this->get('/deals')->assertOk()->assertSee('10% off')
            ->assertDontSee('Minimum order')->assertDontSee('Expires')->assertDontSee('Terms &amp; Conditions', false);
    }

    public function test_empty_states(): void
    {
        $this->get('/deals')->assertOk()
            ->assertSee('There are no products on sale right now.')
            ->assertSee('There are no coupons right now.')
            ->assertDontSee('data-copy-coupon', false);
    }

    public function test_the_number_of_queries_does_not_grow_with_the_list(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/deals')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->product('First');
        Coupon::factory()->create(['coupon_product_type' => 'wine']);
        $count();
        $before = $count();

        foreach (range(1, 6) as $i) {
            $this->product("More {$i}");
            Coupon::factory()->create(['coupon_product_type' => 'wine']);
        }

        $this->assertSame($before, $count());
    }
}
