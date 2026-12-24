<?php

namespace Tests\Feature\Backend;

use App\Models\Brand;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Brands in the Admin Panel: the list, adding, editing, switching off, images and deleting. */
class BrandsTest extends TestCase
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
        return $changes + ['brand_name' => 'Four Roses', 'brand_slug' => 'four-roses', 'brand_is_active' => 1];
    }

    private function product(Brand $brand): ProductFamily
    {
        $family = ProductFamily::factory()->published()->create(['brand_id' => $brand->getKey(), 'category_id' => null]);
        PosItem::factory()->create(['product_item_id' => ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => 'published'])->getKey(), 'pos_item_price' => 20, 'pos_item_qty_on_hand' => 5]);

        return $family;
    }

    /** @return list<string> the names in the list, in order */
    private function names(string $query): array
    {
        preg_match_all('/class="cell-strong"[^>]*>([^<]+)</', $this->getJson('/portal/brands'.$query)->assertOk()->json('list'), $found);

        return array_map(html_entity_decode(...), $found[1]);
    }

    private function queries(string $query): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->names($query);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_only_staff_see_brands_and_only_admins_delete(): void
    {
        $brand = Brand::factory()->create();
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/brands')->assertOk()->assertSee($brand->brand_name)->assertDontSee('data-row-delete', false);
        $this->deleteJson("/portal/brands/{$brand->getKey()}")->assertForbidden();
        $this->assertModelExists($brand);

        auth('admin')->logout();
        $this->get('/portal/brands')->assertRedirect('/portal/login');
        $this->postJson('/portal/brands', $this->fields())->assertUnauthorized();
    }

    public function test_the_list_searches_filters_and_sorts(): void
    {
        $this->travelTo('2026-12-01 18:00:00');
        $bacardi = Brand::factory()->create(['brand_name' => 'Bacardi', 'brand_slug' => 'rum-house']);
        $this->travelBack();
        Brand::factory()->create(['brand_name' => 'Absolut', 'brand_slug' => 'absolut', 'brand_is_active' => false]);
        Brand::factory()->create(['brand_name' => 'Cann', 'brand_slug' => 'cann']);
        $this->product($bacardi);

        $this->assertSame(['Absolut', 'Bacardi', 'Cann'], $this->names(''));
        $this->assertSame(['Bacardi'], $this->names('?q=rum-ho'));
        $this->assertSame(['Bacardi'], $this->names('?q=baca'));
        $this->assertSame(['Absolut'], $this->names('?status=inactive'));
        $this->assertSame(['Bacardi', 'Cann'], $this->names('?status=active'));
        $this->assertSame(['Bacardi'], $this->names('?date=custom&from=2026-12-01&to=2026-12-01'));
        $this->assertSame(['Bacardi', 'Absolut', 'Cann'], $this->names('?sort=products'));
        $this->assertSame('Bacardi', $this->names('?sort=oldest')[0]);
        $this->assertSame(['Cann', 'Bacardi', 'Absolut'], $this->names('?sort=name_desc'));
        $this->assertSame([], $this->names('?q=nothing'));
        $this->assertStringContainsString('Bacardi', $this->getJson('/portal/brands?q=bacardi&suggest=1')->json('html'));
    }

    public function test_the_list_has_pages_without_a_query_per_row(): void
    {
        Brand::factory()->count(30)->create();
        $this->assertCount(25, $this->names(''));
        $this->assertCount(5, $this->names('?page=2'));

        $few = $this->queries('?q='.urlencode(Brand::first()->brand_name));
        $this->assertSame($few, $this->queries(''));
    }

    public function test_a_brand_is_added_in_the_background_with_a_slug_from_its_name(): void
    {
        $this->get('/portal/brands/create')->assertOk()->assertSee('data-slug-from="brand_name"', false);
        $this->postJson('/portal/brands', $this->fields(['brand_name' => '', 'brand_since' => 99, 'brand_website' => 'javascript:alert(1)', 'brand_is_active' => 'maybe']))
            ->assertUnprocessable()->assertJsonValidationErrors(['brand_name', 'brand_since', 'brand_website', 'brand_is_active']);

        $response = $this->postJson('/portal/brands', $this->fields(['brand_name' => 'Château Été', 'brand_slug' => '', 'brand_since' => 1855, 'brand_website' => 'https://example.com', 'brand_description' => '<p>Hi<script>x</script></p>']))->assertCreated();
        $brand = Brand::sole();
        $response->assertExactJson(['redirect' => route('admin.brands.show', $brand)]);
        $this->assertSame(['chateau-ete', 1855, '<p>Hi</p>', true], [$brand->brand_slug, $brand->brand_since, $brand->brand_description, $brand->brand_is_active]);
        $this->get("/portal/brands/{$brand->getKey()}")->assertOk()->assertSee('Brand added.');
    }

    public function test_slugs_stay_unique_and_can_be_changed(): void
    {
        Brand::factory()->create(['brand_slug' => 'taken']);
        $brand = Brand::factory()->create(['brand_name' => 'Four Roses', 'brand_slug' => 'four-roses']);
        $url = "/portal/brands/{$brand->getKey()}";

        $this->putJson($url, $this->fields(['brand_slug' => 'taken']))->assertJsonValidationErrors(['brand_slug' => 'Another brand already has this slug.']);
        $this->putJson($url, $this->fields(['brand_slug' => 'Not OK']))->assertJsonValidationErrors('brand_slug');
        $this->putJson($url, $this->fields(['brand_slug' => 'roses']))->assertOk()->assertJsonPath('message', 'Brand saved');
        $this->get('/brands/roses')->assertOk();
        $this->get('/brands/four-roses')->assertNotFound();
    }

    public function test_an_inactive_brand_leaves_the_website_but_its_products_stay(): void
    {
        $brand = Brand::factory()->create(['brand_name' => 'Four Roses', 'brand_slug' => 'four-roses']);
        $family = $this->product($brand);
        $this->get('/')->assertSee('/brands/four-roses', false);
        $this->get('/brands/four-roses')->assertOk()->assertSee($family->product_family_name);

        $parts = $this->putJson("/portal/brands/{$brand->getKey()}", $this->fields(['brand_is_active' => 0]))->assertOk()->json('parts');
        $this->assertStringContainsString('Inactive', $parts['head']);
        $this->get('/')->assertOk()->assertDontSee('/brands/four-roses', false);
        $this->get('/brands/four-roses')->assertNotFound();
        $this->get('/product/'.$family->product_family_slug)->assertOk()->assertSee('Four Roses');
        $this->assertSame('Four Roses (inactive)', $this->getJson('/portal/brands/search?q=four')->json('results.0.text'));
    }

    public function test_the_page_shows_products_and_takes_a_logo(): void
    {
        $brand = Brand::factory()->create();
        $family = $this->product($brand);
        $this->postJson("/portal/images/brand/{$brand->getKey()}/logo", ['images' => [UploadedFile::fake()->image('logo.png', 300, 300)]])->assertOk();

        $this->get("/portal/brands/{$brand->getKey()}")->assertOk()->assertSee($family->product_family_name)->assertSee("/portal/products/{$family->getKey()}", false);
        $this->assertStringContainsString('/storage/media/brand/', $this->getJson('/portal/brands')->json('list'));
    }

    public function test_a_brand_with_products_is_kept_and_an_empty_one_is_deleted_with_its_images(): void
    {
        $used = Brand::factory()->create(['brand_name' => 'Used']);
        $family = $this->product($used);
        $empty = Brand::factory()->create(['brand_name' => 'Empty']);
        Brand::factory()->create(['brand_name' => 'Empty Two']);
        $this->postJson("/portal/images/brand/{$empty->getKey()}/logo", ['images' => [UploadedFile::fake()->image('logo.png', 300, 300)]])->assertOk();

        $this->deleteJson("/portal/brands/{$used->getKey()}")->assertUnprocessable()->assertJsonPath('message', 'Give its products another brand first, or set it to Inactive.');
        $this->assertSame($used->getKey(), $family->fresh()->brand_id);

        // The filters in the address still count for the list that comes back.
        $list = $this->deleteJson("/portal/brands/{$empty->getKey()}?q=empty")->assertOk()->assertJsonPath('message', 'Brand deleted')->json('list');
        $this->assertStringContainsString('Empty Two', $list);
        $this->assertStringNotContainsString('Used', $list);
        $this->assertModelMissing($empty);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
