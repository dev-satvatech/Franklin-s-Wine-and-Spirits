<?php

namespace Tests\Feature\Backend;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductReview;
use App\Models\ProductTag;
use App\Models\User;
use App\Services\Cart\CartLine;
use App\Services\Coupons\CouponCalculator;
use App\Services\Orders\OrderPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Create Product Family on the Products page, and deleting a product family or one product item on the product's page. */
class ProductCreateDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->department = Department::factory()->create();
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    /** @param  array<string, mixed>  $changes */
    private function form(array $changes = []): array
    {
        return $changes + [
            'product_family_name' => 'Four Roses Bourbon', 'product_family_slug' => '', 'department_id' => $this->department->getKey(), 'category_id' => '', 'brand_id' => '',
            'product_family_status' => 'draft',
            'items' => [0 => $this->item(), 1001 => $this->item(['upc' => '012345678905', 'product_item_volume' => '1.75', 'product_item_volume_unit' => 'l'])],
        ];
    }

    /** @param  array<string, mixed>  $changes */
    private function item(array $changes = []): array
    {
        return $changes + ['upc' => '036000291452', 'product_item_volume' => '750', 'product_item_volume_unit' => 'ml', 'product_item_pack_count' => '1', 'product_item_container' => ''];
    }

    /** @return array{ProductFamily, ProductItem, ProductItem} */
    private function product(): array
    {
        $family = ProductFamily::factory()->create(['department_id' => $this->department->getKey()]);

        return [$family, ...ProductItem::factory()->count(2)->create(['product_family_id' => $family->getKey()])];
    }

    public function test_a_product_is_created_with_its_items_and_opens(): void
    {
        $brand = Brand::factory()->create();
        $category = Category::factory()->create(['department_id' => $this->department->getKey()]);
        $tag = ProductTag::factory()->create();
        $this->get('/portal/products')->assertOk()->assertSee('Create Product Family')->assertSee('/portal/products/create', false);
        $this->get('/portal/products/create')->assertOk()->assertSee('Product item')->assertSee('items[0][upc]', false);

        $form = $this->form(['brand_id' => $brand->getKey(), 'category_id' => $category->getKey(), 'product_family_description' => '<p>Mellow<script>x</script></p>']);
        $form['items'][0]['tags'] = [$tag->getKey()];
        $response = $this->postJson('/portal/products', $form)->assertCreated();

        $family = ProductFamily::sole();
        $response->assertJson(['redirect' => route('admin.products.show', $family)]);
        $this->assertSame(['four-roses-bourbon', '<p>Mellow</p>', ProductStatus::Draft, $brand->getKey(), $category->getKey()],
            [$family->product_family_slug, $family->product_family_description, $family->product_family_status, $family->brand_id, $family->category_id]);

        [$small, $large] = $family->items()->orderBy('product_item_sort_order')->get()->all();
        $this->assertSame(['00036000291452', '750.00', 'ml', ProductStatus::Draft], [$small->product_item_gtin, $small->product_item_volume, $small->product_item_volume_unit, $small->product_item_status]);
        $this->assertSame(['00012345678905', '1.75', 1], [$large->product_item_gtin, $large->product_item_volume, $large->product_item_sort_order]);
        $this->assertSame([$tag->getKey()], $small->tags->modelKeys());
        $this->assertNotContains('product_item_container', $family->product_family_locked_fields);
        $this->assertSame(['012345678905', '00012345678905', 'staff'], array_values($large->barcodes()->sole()->only(['product_barcode_code_raw', 'product_barcode_gtin14', 'product_barcode_source'])));

        $this->get($response->json('redirect'))->assertOk()->assertSee('Product family created')->assertSee('012345678905');
    }

    public function test_without_javascript_it_redirects_and_a_published_product_publishes_its_items(): void
    {
        $response = $this->post('/portal/products', $this->form(['product_family_status' => 'published']))->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.products.show', ProductFamily::sole()));
        $this->assertSame(2, ProductItem::where('product_item_status', ProductStatus::Published)->count());
    }

    public function test_required_fields_and_every_item_are_checked_before_anything_is_saved(): void
    {
        $this->postJson('/portal/products', [])->assertJsonValidationErrors(['product_family_name', 'product_family_slug', 'department_id', 'product_family_status', 'items']);
        $this->postJson('/portal/products', $this->form(['items' => [
            0 => $this->item(['upc' => '']), 3 => $this->item(['upc' => '036000291453']), 4 => $this->item(['product_item_volume_unit' => '', 'product_item_pack_count' => '']),
        ]]))->assertJsonValidationErrors([
            'items.0.upc' => 'The UPC field is required.', 'items.3.upc' => 'not a valid UPC', 'items.4.product_item_volume_unit' => 'Choose the unit', 'items.4.product_item_pack_count' => 'The pack count field is required.',
        ])->assertJsonMissingValidationErrors(['items.3.product_item_volume_unit', 'items.4.upc']);

        $elsewhere = Category::factory()->create();
        $this->postJson('/portal/products', $this->form(['category_id' => $elsewhere->getKey()]))->assertJsonValidationErrors('category_id');

        $this->from('/portal/products/create')->post('/portal/products', $this->form(['department_id' => '']))->assertRedirect('/portal/products/create');
        $this->get('/portal/products/create')->assertSee('Four Roses Bourbon')->assertSee('items[1001][upc]', false)->assertSee('012345678905');
        $this->assertDatabaseEmpty('product_families');
        $this->assertDatabaseEmpty('product_items');
    }

    public function test_a_upc_or_slug_is_used_once(): void
    {
        $same = $this->form(['items' => [$this->item(), $this->item(['upc' => '0 36000-29145 2'])]]);
        $this->postJson('/portal/products', $same)->assertJsonValidationErrors(['items.0.upc' => 'same UPC', 'items.1.upc' => 'same UPC']);

        [$family, $item, $other] = $this->product();
        $item->update(['product_item_gtin' => '00036000291452']);
        ProductBarcode::factory()->create(['product_item_id' => $other->getKey(), 'product_barcode_gtin14' => '00012345678905']);
        $family->update(['product_family_name' => 'Taken', 'product_family_slug' => 'four-roses-bourbon']);
        $this->postJson('/portal/products', $this->form())->assertJsonValidationErrors(['items.0.upc' => 'belongs to “Taken”', 'items.1001.upc' => 'belongs to “Taken”', 'product_family_slug' => 'already has this slug']);
        $this->assertDatabaseCount('product_families', 1);
    }

    public function test_what_bottlepos_owns_is_not_taken_from_the_form(): void
    {
        $this->postJson('/portal/products', $this->form(['items' => [$this->item(['pos_item_price' => 5, 'product_family_locked_fields' => ['x']])]]))->assertCreated();
        $this->assertDatabaseEmpty('pos_items');
        $this->assertNotContains('x', ProductFamily::sole()->product_family_locked_fields ?? []);
    }

    public function test_one_item_is_deleted_with_what_belongs_to_it(): void
    {
        [$family, $item, $kept] = $this->product();
        $pos = PosItem::factory()->create(['product_item_id' => $item->getKey()]);
        $this->postJson("/portal/images/product_item/{$item->getKey()}/images", ['images' => [UploadedFile::fake()->image('a.png', 300, 300)]])->assertOk();
        ProductBarcode::factory()->create(['product_item_id' => $item->getKey()]);
        User::factory()->create()->wishlists()->create(['product_item_id' => $item->getKey()]);

        $this->get("/portal/products/{$family->getKey()}")->assertOk()->assertSee('Delete product item')->assertSee('Delete product family')
            ->assertSee("Delete the product family “{$family->product_family_name}”?")->assertSee('This also deletes its 2 product items')->assertSee('adds it again as a new draft');
        $this->delete("/portal/products/{$family->getKey()}/sizes/{$item->getKey()}")
            ->assertRedirect("/portal/products/{$family->getKey()}")->assertSessionHas('status', fn (string $text) => str_contains($text, 'deleted'));

        $this->assertModelMissing($item);
        $this->assertModelExists($kept);
        $this->assertNull($pos->refresh()->product_item_id);
        foreach (['product_barcodes', 'wishlists', 'media'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame([], Storage::disk('public')->allFiles());

        // The last one goes with the product.
        $this->delete("/portal/products/{$family->getKey()}/sizes/{$kept->getKey()}")->assertSessionHasErrors(['delete' => 'It is the only product item. Delete the whole product family instead.']);
        $this->assertModelExists($kept);
    }

    public function test_an_item_of_another_product_is_not_found(): void
    {
        [$family] = $this->product();
        [, $other] = $this->product();
        $this->delete("/portal/products/{$family->getKey()}/sizes/{$other->getKey()}")->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_a_product_is_deleted_with_all_its_items(): void
    {
        [$family, $item] = $this->product();
        $brand = Brand::factory()->create();
        $family->update(['brand_id' => $brand->getKey()]);
        ProductReview::factory()->create(['product_family_id' => $family->getKey()]);
        foreach (["product_family/{$family->getKey()}", "product_item/{$item->getKey()}"] as $owner) {
            $this->postJson("/portal/images/{$owner}/images", ['images' => [UploadedFile::fake()->image('a.png', 300, 300)]])->assertOk();
        }

        $this->delete("/portal/products/{$family->getKey()}")->assertRedirect('/portal/products')->assertSessionHas('status', "Product family “{$family->product_family_name}” deleted.");

        foreach (['product_families', 'product_items', 'product_reviews', 'media'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertModelExists($brand);
        $this->get("/portal/products/{$family->getKey()}")->assertNotFound();
    }

    public function test_deleting_keeps_the_orders_and_only_unlinks_them(): void
    {
        [$family, $sold, $other] = $this->product();
        $order = Order::factory()->create();
        $lines = collect([$sold, $other])->map(fn (ProductItem $item) => OrderItem::factory()->for($order)->create([
            'product_item_id' => $item->getKey(), 'department_id' => $this->department->getKey(), 'order_item_name' => 'Four Roses', 'order_item_size_label' => '750ml', 'order_item_gtin' => '00036000291452',
        ]));
        $before = [$order->fresh()->getAttributes(), $lines->map(fn (OrderItem $line) => Arr::except($line->fresh()->getAttributes(), 'product_item_id'))->all()];
        $page = "/portal/products/{$family->getKey()}";

        $this->get($page)->assertSee('Orders keep their items and prices')->assertDontSee('It can’t be deleted');
        $this->delete("{$page}/sizes/{$sold->getKey()}")->assertSessionHasNoErrors();
        $this->assertSame([null, $other->getKey()], $lines->map(fn (OrderItem $line) => $line->fresh()->product_item_id)->all());
        $this->delete($page)->assertSessionHasNoErrors()->assertRedirect('/portal/products');

        $this->assertModelMissing($family);
        $this->assertSame([null, null], $lines->map(fn (OrderItem $line) => $line->fresh()->product_item_id)->all());
        $this->assertSame($before, [$order->fresh()->getAttributes(), $lines->map(fn (OrderItem $line) => Arr::except($line->fresh()->getAttributes(), 'product_item_id'))->all()]);

        // The order still opens and shows what was sold, for staff, in the email and in the report.
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Four Roses')->assertSee('00036000291452');
        $line = app(OrderPresenter::class)->forEmail($order->fresh())['items'][0];
        $this->assertSame(['Four Roses', '750ml', null, null], [$line['name'], $line['size'], $line['url'], $line['image']]);
    }

    public function test_a_coupon_only_for_a_deleted_product_works_on_nothing(): void
    {
        [$family, $item, $other] = $this->product();
        $coupon = Coupon::factory()->create(['coupon_code' => 'SPRING', 'coupon_products' => (string) $item->getKey()]);
        $page = "/portal/products/{$family->getKey()}";

        $this->get($page)->assertSee('It is chosen in the coupon SPRING')->assertDontSee('It can’t be deleted');
        $this->delete("{$page}/sizes/{$item->getKey()}")->assertSessionHasNoErrors();
        $this->assertModelMissing($item);

        // An empty list would mean every product.
        $this->assertSame([(string) $item->getKey()], $coupon->refresh()->productList());
        $this->get("/portal/coupons/{$coupon->getKey()}")->assertOk()->assertSee("Product {$item->getKey()} (deleted)");
        foreach ([$other->getKey(), null] as $id) {
            $line = new CartLine(1, 1, $id, 'Rum', '', null, '', 1000, 1000, 1, 1, 1000, 0.0, 0, null, $this->department->department_key);
            $this->assertSame(0, app(CouponCalculator::class)->evaluate($coupon, [$line], 1000, null, null, [1 => 1000])->discountCents);
        }

        $coupon->update(['coupon_products' => null, 'coupon_exclude_products' => (string) $other->getKey()]);
        $this->delete($page)->assertRedirect('/portal/products')->assertSessionHasNoErrors();
        $this->assertModelMissing($family);
        $this->assertModelExists($coupon);
    }

    public function test_shop_managers_add_products_but_only_admins_delete_them(): void
    {
        [$family, $item] = $this->product();
        $page = "/portal/products/{$family->getKey()}";
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/products/create')->assertOk();
        $this->get($page)->assertOk()->assertDontSee('Delete product')->assertSee('confirm-dialog', false);
        $this->delete($page)->assertForbidden();
        $this->delete("{$page}/sizes/{$item->getKey()}")->assertForbidden();

        $this->actingAs(User::factory()->withRole('staff')->create(), 'admin');
        $this->get('/portal/products')->assertOk()->assertDontSee('Create Product Family');
        $this->get('/portal/products/create')->assertForbidden();
        $this->postJson('/portal/products', $this->form())->assertForbidden();
    }
}
