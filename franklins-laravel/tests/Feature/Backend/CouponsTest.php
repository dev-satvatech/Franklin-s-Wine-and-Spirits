<?php

namespace Tests\Feature\Backend;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Brand;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Order;
use App\Models\OrderAppliedCoupon;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Settings\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Coupons in the Admin Panel: the list, adding, editing, what they apply to, usage and deleting. */
class CouponsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function fields(array $changes = []): array
    {
        return $changes + ['coupon_code' => 'SUMMER-10', 'coupon_discount_type' => 1, 'coupon_amount' => '10', 'coupon_status' => 1, 'coupon_allow_free_delivery' => 0, 'coupon_individual_use' => 0];
    }

    private function day(int $days): string
    {
        return now(StoreSettings::timezone())->addDays($days)->toDateString();
    }

    private function item(string $name, array $data = []): ProductItem
    {
        return ProductItem::factory()->create($data + ['product_family_id' => ProductFamily::factory()->create(['product_family_name' => $name, 'category_id' => null])->getKey()]);
    }

    /** @return list<string> the codes in the list, in order */
    private function codes(string $query): array
    {
        preg_match_all('/class="cell-strong"[^>]*>([^<]+)</', $this->getJson('/portal/coupons'.$query)->assertOk()->json('list'), $found);

        return $found[1];
    }

    public function test_only_staff_see_coupons_and_only_admins_delete(): void
    {
        $coupon = Coupon::factory()->create();
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/coupons')->assertOk()->assertSee($coupon->coupon_code)->assertDontSee('data-row-delete', false);
        $this->deleteJson("/portal/coupons/{$coupon->getKey()}")->assertForbidden();
        $this->assertModelExists($coupon);

        auth('admin')->logout();
        $this->get('/portal/coupons')->assertRedirect('/portal/login');
        $this->getJson('/portal/coupons/products')->assertUnauthorized();
        $this->postJson('/portal/coupons', $this->fields())->assertUnauthorized();
    }

    public function test_the_list_searches_filters_and_sorts(): void
    {
        $this->travelTo('2026-12-01 18:00:00');
        Coupon::factory()->create(['coupon_code' => 'OLD', 'coupon_description' => 'Spring sale', 'coupon_expiry_date' => '2026-12-02']);
        $this->travelBack();
        Coupon::factory()->create(['coupon_code' => 'FIVE', 'coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => 5, 'coupon_expiry_date' => $this->day(0), 'coupon_used' => 3]);
        Coupon::factory()->create(['coupon_code' => 'FULL', 'coupon_usage_limit' => 2, 'coupon_used' => 2]);
        Coupon::factory()->create(['coupon_code' => 'OFF', 'coupon_status' => CouponStatus::Inactive]);
        Coupon::factory()->create(['coupon_code' => 'ENDED', 'coupon_status' => CouponStatus::Expired]);
        Coupon::factory()->create(['coupon_code' => 'SHIP', 'coupon_amount' => 0, 'coupon_allow_free_delivery' => true, 'coupon_expiry_date' => $this->day(9)]);

        $this->assertSame(['ENDED', 'FIVE', 'FULL', 'OFF', 'OLD', 'SHIP'], $this->codes('?sort=code'));
        $this->assertSame(['OLD'], $this->codes('?q=spring'));
        $this->assertSame(['FIVE'], $this->codes('?q=fiv'));
        $this->assertSame(['OFF'], $this->codes('?status=inactive'));
        $this->assertSame(['ENDED'], $this->codes('?status=expired'));
        $this->assertSame(['FIVE', 'FULL', 'OLD', 'SHIP'], $this->codes('?status=active&sort=code'));
        $this->assertSame(['FIVE'], $this->codes('?type=fixed'));
        $this->assertSame(['SHIP'], $this->codes('?type=delivery'));
        $this->assertSame(['ENDED', 'FULL', 'OFF', 'OLD'], $this->codes('?type=percentage&sort=code'));
        $this->assertSame(['FIVE', 'SHIP'], $this->codes('?validity=valid&sort=code'));
        $this->assertSame(['ENDED', 'OLD'], $this->codes('?validity=expired&sort=code'));
        $this->assertSame(['FULL'], $this->codes('?validity=used_up'));
        $this->assertSame(['ENDED', 'FULL', 'OFF'], $this->codes('?validity=no_end&sort=code'));
        $this->assertSame(['OLD'], $this->codes('?date=custom&from=2026-12-01&to=2026-12-01'));
        $this->assertSame(['FIVE', 'SHIP'], array_slice($this->codes('?sort=ending'), 0, 2));
        $this->assertSame('OLD', array_last($this->codes('?sort=ending')));
        $this->assertSame(['FIVE', 'FULL'], array_slice($this->codes('?sort=used'), 0, 2));
        $this->assertSame([], $this->codes('?q=nothing'));
        $this->assertStringContainsString('5.00 off', $this->getJson('/portal/coupons?q=five&suggest=1')->json('html'));
    }

    public function test_a_coupon_is_added_and_saved(): void
    {
        $wine = Department::factory()->create(['department_name' => 'Wine', 'department_slug' => 'wine']);
        $item = $this->item('Merlot');
        $gin = $this->item('Gin');
        $this->get('/portal/coupons/create')->assertOk()->assertSee('Wine');

        $response = $this->postJson('/portal/coupons', $this->fields([
            'coupon_code' => ' summer-10 ', 'coupon_description' => 'Ten off', 'coupon_expiry_date' => $this->day(0), 'coupon_minimum_spend' => '25.50', 'coupon_maximum_spend' => '200',
            'coupon_usage_limit' => '100', 'coupon_usage_per_user' => '1', 'coupon_product_type' => ['wine'], 'coupon_products' => [(string) $item->getKey()], 'coupon_exclude_products' => [(string) $gin->getKey()],
        ]))->assertCreated();
        $coupon = Coupon::sole();
        $response->assertExactJson(['redirect' => route('admin.coupons.show', $coupon)]);
        $this->assertSame(['SUMMER-10', '25.50', '200.00', 100, 1, 0, 0], [$coupon->coupon_code, $coupon->coupon_minimum_spend, $coupon->coupon_maximum_spend,
            $coupon->coupon_usage_limit, $coupon->coupon_usage_per_user, $coupon->coupon_usage_limit_product, $coupon->coupon_used]);
        $this->assertSame([['wine'], [(string) $item->getKey()], [(string) $gin->getKey()], []], [$coupon->productTypeList(), $coupon->productList(), $coupon->excludedProductList(), $coupon->excludedProductTypeList()]);
        $this->get("/portal/coupons/{$coupon->getKey()}")->assertOk()->assertSee('Merlot')->assertSee('All of Wine')->assertSee("/portal/departments/{$wine->getKey()}", false);

        // Everything taken out again; the number of uses isn't part of the form.
        $coupon->update(['coupon_used' => 7]);
        $parts = $this->putJson("/portal/coupons/{$coupon->getKey()}", $this->fields(['coupon_status' => 2, 'coupon_expiry_date' => '', 'coupon_maximum_spend' => '', 'coupon_used' => 0]))->assertOk()->json('parts');
        $coupon->refresh();
        $this->assertSame([null, null, null, null, 7, CouponStatus::Inactive], [$coupon->coupon_products, $coupon->coupon_product_type, $coupon->coupon_maximum_spend, $coupon->coupon_expiry_date, $coupon->coupon_used, $coupon->coupon_status]);
        $this->assertStringContainsString('Inactive', $parts['head']);
        $this->assertStringContainsString('Every product.', $parts['scope']);
    }

    public function test_the_description_keeps_simple_formatting_only(): void
    {
        $this->assertMatchesRegularExpression('/<textarea id="coupon_description"[^>]* data-rich-text/', $this->get('/portal/coupons/create')->assertOk()->getContent());

        // 500 characters to read, more with the formatting.
        $text = str_repeat('a', 499);
        $this->postJson('/portal/coupons', $this->fields(['coupon_description' => "<p onclick=\"x()\"><b>{$text}é</b></p><script>x</script>"]))->assertCreated();
        $coupon = Coupon::sole();
        $this->assertSame("<p><strong>{$text}é</strong></p>", $coupon->coupon_description);
        $this->get('/portal/coupons')->assertOk()->assertDontSee('&lt;strong&gt;', false);

        $this->putJson("/portal/coupons/{$coupon->getKey()}", $this->fields(['coupon_description' => "<p>{$text}aa</p>"]))->assertJsonValidationErrors('coupon_description');
    }

    public function test_wrong_values_are_refused(): void
    {
        $item = (string) $this->item('Merlot')->getKey();
        Coupon::factory()->create(['coupon_code' => 'Save20']);
        foreach ([
            'coupon_code' => [['coupon_code' => ''], ['coupon_code' => 'save20'], ['coupon_code' => 'TWO WORDS'], ['coupon_code' => str_repeat('A', 51)]],
            'coupon_amount' => [['coupon_amount' => 101], ['coupon_amount' => 0], ['coupon_amount' => -5], ['coupon_amount' => '1.234'], ['coupon_amount' => 'ten']],
            'coupon_discount_type' => [['coupon_discount_type' => 3]],
            'coupon_status' => [['coupon_status' => 3], ['coupon_status' => 9]],
            'coupon_expiry_date' => [['coupon_expiry_date' => $this->day(-1)], ['coupon_expiry_date' => 'soon']],
            'coupon_maximum_spend' => [['coupon_minimum_spend' => 50, 'coupon_maximum_spend' => 40]],
            'coupon_usage_limit' => [['coupon_usage_limit' => -1], ['coupon_usage_limit' => 1.5]],
            'coupon_usage_per_user' => [['coupon_usage_limit' => 5, 'coupon_usage_per_user' => 6]],
            'coupon_products' => [['coupon_products' => ['999999']], ['coupon_products' => 'x']],
            'coupon_product_type' => [['coupon_product_type' => ['gone']]],
            'coupon_exclude_products' => [['coupon_products' => [$item], 'coupon_exclude_products' => [$item]]],
        ] as $field => $cases) {
            foreach ($cases as $case) {
                $this->postJson('/portal/coupons', $this->fields($case))->assertUnprocessable()->assertJsonValidationErrors($field);
            }
        }
        $this->assertSame(1, Coupon::count());

        $this->postJson('/portal/coupons', $this->fields(['coupon_code' => 'SHIP', 'coupon_amount' => '', 'coupon_allow_free_delivery' => 1]))->assertCreated();
        $this->postJson('/portal/coupons', $this->fields(['coupon_code' => 'BIG', 'coupon_amount' => 150, 'coupon_discount_type' => 2]))->assertCreated();
    }

    public function test_an_old_coupon_can_still_be_edited(): void
    {
        $coupon = Coupon::factory()->create(['coupon_code' => 'OLD', 'coupon_expiry_date' => '2026-01-31', 'coupon_status' => CouponStatus::Expired, 'coupon_products' => '424242', 'coupon_product_type' => 'gone']);
        $url = "/portal/coupons/{$coupon->getKey()}";
        $this->get($url)->assertOk()->assertSee('Product 424242 (deleted)');

        $this->putJson($url, $this->fields(['coupon_code' => 'OLD', 'coupon_description' => 'Was nice', 'coupon_expiry_date' => '2026-01-31', 'coupon_status' => 3, 'coupon_products' => ['424242'], 'coupon_product_type' => ['gone']]))->assertOk();
        $this->assertSame(['Was nice', CouponStatus::Expired, '424242'], [$coupon->fresh()->coupon_description, $coupon->fresh()->coupon_status, $coupon->fresh()->coupon_products]);
        $this->putJson($url, $this->fields(['coupon_code' => 'OLD', 'coupon_expiry_date' => '2026-01-30']))->assertJsonValidationErrors('coupon_expiry_date');
    }

    public function test_products_are_found_by_name_brand_and_barcode(): void
    {
        $item = $this->item('Small Batch', ['product_item_gtin' => '00012345678905']);
        $item->family->update(['brand_id' => Brand::factory()->create(['brand_name' => 'Four Roses'])->getKey()]);
        $this->item('Merlot');

        foreach (['small', 'roses batch', '012345678905'] as $search) {
            $this->assertSame([$item->getKey()], $this->getJson('/portal/coupons/products?q='.urlencode($search))->assertOk()->json('results.*.id'), $search);
        }
        $this->assertCount(2, $this->getJson('/portal/coupons/products')->json('results'));
        $this->assertSame([], $this->getJson('/portal/coupons/products?q=zzz')->json('results'));
    }

    public function test_orders_keep_their_discount_when_the_coupon_is_deleted(): void
    {
        $coupon = Coupon::factory()->create(['coupon_code' => 'GONE', 'coupon_used' => 1]);
        $order = Order::factory()->create(['order_first_name' => 'Dana', 'order_last_name' => 'Reed']);
        $use = OrderAppliedCoupon::create(['order_id' => $order->getKey(), 'coupon_id' => $coupon->getKey(), 'order_applied_coupon_code' => 'GONE',
            'order_applied_coupon_discount_type' => 1, 'order_applied_coupon_discount_value' => 10, 'order_applied_coupon_discount_amount' => 4.25]);
        $this->postJson("/portal/images/coupon/{$coupon->getKey()}/image", ['images' => [UploadedFile::fake()->image('a.png', 300, 300)]])->assertOk();

        $this->get("/portal/coupons/{$coupon->getKey()}")->assertOk()->assertSee('Order '.$order->order_number)->assertSee('Dana Reed')->assertSee('$4.25');
        $this->deleteJson("/portal/coupons/{$coupon->getKey()}?status=active")->assertOk()->assertJsonPath('message', 'Coupon deleted');

        $this->assertModelMissing($coupon);
        $this->assertSame([null, 'GONE', '4.25'], [$use->fresh()->coupon_id, $use->fresh()->order_applied_coupon_code, $use->fresh()->order_applied_coupon_discount_amount]);
        $this->get("/portal/orders/{$order->order_number}")->assertOk()->assertSee('GONE');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
