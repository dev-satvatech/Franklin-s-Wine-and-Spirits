<?php

namespace Tests\Feature\Backend;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Adding and deleting departments, categories and tags, changing addresses, the visual editor, tag colours and the brand search. */
class CatalogEditingTest extends TestCase
{
    use RefreshDatabase;

    private Department $wine;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->wine = Department::factory()->create(['department_slug' => 'wine', 'department_name' => 'Wine']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function department(array $changes = []): array
    {
        return $changes + ['department_name' => 'Craft Cider', 'department_slug' => '', 'department_sort_order' => 5, 'department_is_active' => 1];
    }

    private function category(array $changes = []): array
    {
        return $changes + ['category_name' => 'Red', 'category_slug' => 'red', 'category_sort_order' => 5, 'category_is_active' => 1, 'department_id' => $this->wine->getKey(), 'parent_category_id' => ''];
    }

    private function product(array $data = []): ProductFamily
    {
        $family = ProductFamily::factory()->published()->create($data + ['department_id' => $this->wine->getKey(), 'category_id' => null, 'brand_id' => null]);
        PosItem::factory()->create(['product_item_id' => ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => 'published'])->getKey(), 'pos_item_price' => 20, 'pos_item_qty_on_hand' => 5]);

        return $family;
    }

    /** As in a new request; services that remember links are made again. */
    private function visit(string $url)
    {
        app()->forgetScopedInstances();

        return $this->get($url);
    }

    public function test_a_department_is_added_and_opens_on_the_website(): void
    {
        $this->get('/portal/departments')->assertSee('Add department');
        $this->get('/portal/departments/create')->assertOk();
        $this->post('/portal/departments', $this->department(['department_name' => '']))->assertSessionHasErrors('department_name');
        $this->post('/portal/departments', $this->department(['department_slug' => 'wine']))->assertSessionHasErrors(['department_slug' => 'Another department already has this slug.']);
        $response = $this->post('/portal/departments', $this->department())->assertSessionHasNoErrors();

        $cider = Department::where('department_slug', 'craft-cider')->sole();
        $response->assertRedirect("/portal/departments/{$cider->getKey()}");
        $this->assertSame('craft-cider', $cider->department_key);
        $this->visit('/shop/craft-cider')->assertOk()->assertSee('Craft Cider');
    }

    public function test_only_empty_departments_are_deleted_and_only_by_admins(): void
    {
        $empty = Department::factory()->create();
        $this->postJson("/portal/images/department/{$empty->getKey()}/thumbnail", ['images' => [UploadedFile::fake()->image('a.png', 300, 300)]])->assertOk();
        $this->product();

        $this->from("/portal/departments/{$this->wine->getKey()}")->delete("/portal/departments/{$this->wine->getKey()}")->assertSessionHasErrors();
        $this->assertModelExists($this->wine);

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->delete("/portal/departments/{$empty->getKey()}")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->delete("/portal/departments/{$empty->getKey()}")->assertRedirect('/portal/departments');
        $this->assertModelMissing($empty);
        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_first_address_of_a_department_leads_to_the_new_one(): void
    {
        $this->visit('/shop/wine')->assertOk();
        $this->putJson("/portal/departments/{$this->wine->getKey()}", $this->department(['department_name' => 'Wine', 'department_slug' => 'fine-wine']))->assertOk();

        $this->visit('/shop/wine?sort=price_asc')->assertRedirect('/shop/fine-wine?sort=price_asc');
        $this->visit('/shop/fine-wine')->assertOk();
        $this->visit('/')->assertOk()->assertSee('/shop/fine-wine', false)->assertDontSee('/shop/wine"', false);
        $this->assertSame('wine', $this->wine->fresh()->department_key);
    }

    public function test_a_category_is_added_moved_with_its_subcategories_and_deleted(): void
    {
        $this->post('/portal/categories', $this->category())->assertSessionHasNoErrors();
        $red = Category::where('category_slug', 'red')->sole();
        $this->post('/portal/categories', $this->category(['category_name' => 'Merlot', 'category_slug' => '', 'parent_category_id' => $red->getKey()]))->assertSessionHasNoErrors();
        $merlot = Category::where('category_path', 'red/merlot')->sole();
        $this->post('/portal/categories', $this->category())->assertSessionHasErrors('category_slug');

        $this->putJson("/portal/categories/{$red->getKey()}", $this->category(['category_slug' => 'red-wine']))->assertOk();
        $this->assertSame('red-wine/merlot', $merlot->fresh()->category_path);
        $this->visit('/shop/wine/red-wine')->assertOk();

        $this->delete("/portal/categories/{$red->getKey()}")->assertSessionHasErrors();
        $this->delete("/portal/categories/{$merlot->getKey()}")->assertRedirect('/portal/categories');
        $this->delete("/portal/categories/{$red->getKey()}")->assertRedirect('/portal/categories');
        $this->assertDatabaseEmpty('categories');
    }

    public function test_the_visual_editor_keeps_formatting_and_drops_everything_else(): void
    {
        $this->putJson("/portal/departments/{$this->wine->getKey()}", $this->department(['department_name' => 'Wine', 'department_slug' => 'wine',
            'department_description' => '<h2 class="x" onclick="a()">Our wines</h2><p>From <strong>France</strong><script>alert(1)</script> &amp; <a href="javascript:alert(1)">Spain</a> <a href="/about" target="_blank">about</a><img src=x onerror=alert(1)></p><ul><li>One</li></ul>']))->assertOk();

        $expected = '<h2>Our wines</h2><p>From <strong>France</strong> &amp; Spain <a href="/about">about</a></p><ul><li>One</li></ul>';
        $this->assertSame($expected, $this->wine->fresh()->department_description);
        $this->product();
        $this->visit('/shop/wine')->assertOk()->assertSee($expected, false);

        $this->putJson("/portal/departments/{$this->wine->getKey()}", $this->department(['department_name' => 'Wine', 'department_slug' => 'wine', 'department_description' => '<p><br></p>']))->assertOk();
        $this->assertNull($this->wine->fresh()->department_description);

        // Text from before the editor, and text put in the database another way.
        $this->wine->update(['department_description' => "One < two\nline\n\nNext"]);
        $this->visit('/shop/wine')->assertSee('<p>One &lt; two<br>', false)->assertSee('<p>Next</p>', false);
        $this->wine->update(['department_description' => '<p>Hi<script>alert(9)</script></p>']);
        $this->visit('/shop/wine')->assertSee('<p>Hi</p>', false)->assertDontSee('alert(9)', false);
    }

    public function test_tags_are_added_coloured_shown_as_badges_and_deleted(): void
    {
        $tag = ['product_tag_name' => 'Staff Pick', 'product_tag_is_active' => 1, 'product_tag_bg_color' => '#123456', 'product_tag_text_color' => '#fefefe'];
        $this->post('/portal/tags', ['product_tag_bg_color' => 'red;}'] + $tag)->assertSessionHasErrors('product_tag_bg_color');
        $this->post('/portal/tags', $tag)->assertSessionHasNoErrors();
        $this->post('/portal/tags', $tag)->assertSessionHasErrors('product_tag_name');
        $staff = ProductTag::where('product_tag_slug', 'staff-pick')->sole();

        $family = $this->product();
        $family->items->first()->tags()->attach($staff);
        foreach (['/portal/products', '/portal/tags', '/portal/products/'.$family->getKey()] as $page) {
            $html = $this->visit($page)->assertOk()->assertSee('Staff Pick')->getContent();
            $this->assertMatchesRegularExpression('/style="[^"]*#123456[^"]*#fefefe/', $html, $page);
        }

        $this->delete("/portal/tags/{$staff->getKey()}")->assertRedirect('/portal/tags');
        $this->assertModelMissing($staff);
        $this->assertModelExists($family);
        $builtIn = ProductTag::factory()->create(['product_tag_slug' => 'new-arrival', 'product_tag_name' => 'New Arrival']);
        $this->assertTrue($builtIn->isBuiltIn());
        $this->delete("/portal/tags/{$builtIn->getKey()}")->assertSessionHasErrors();
        $this->assertModelExists($builtIn);
    }

    public function test_brands_are_searched_twenty_at_a_time(): void
    {
        Brand::factory()->count(25)->sequence(fn ($s) => ['brand_name' => sprintf('Château %02d', $s->index)])->create();
        $hundred = Brand::factory()->create(['brand_name' => '100% Agave']);

        $first = $this->getJson('/portal/brands/search?q=Château')->assertOk()->assertJsonCount(20, 'results')->assertJson(['pagination' => ['more' => true]]);
        $this->assertSame('Château 00', $first->json('results.0.text'));
        $this->getJson('/portal/brands/search?q=Château&page=2')->assertJsonCount(5, 'results')->assertJson(['pagination' => ['more' => false]]);
        $this->getJson('/portal/brands/search?q=0%25')->assertExactJson(['results' => [['id' => $hundred->brand_id, 'text' => '100% Agave']], 'pagination' => ['more' => false]]);
        $this->getJson('/portal/brands/search?q[]=x')->assertOk();

        // The page holds the product's own brand only, not the whole list.
        $family = $this->product(['brand_id' => $hundred->brand_id]);
        $this->get("/portal/products/{$family->getKey()}")->assertOk()->assertSee('100% Agave')->assertDontSee('Château 01');
        auth('admin')->logout();
        $this->getJson('/portal/brands/search')->assertUnauthorized();
    }

    public function test_the_product_page_shows_every_image_of_the_product_and_its_sizes(): void
    {
        $family = $this->product();
        $item = $family->items->first();
        foreach ([['product_family', $family->getKey(), ['front.png' => 500, 'back.png' => 510]], ['product_item', $item->getKey(), ['size.png' => 520]]] as [$owner, $id, $files]) {
            $this->postJson("/portal/images/{$owner}/{$id}/images", ['images' => collect($files)->map(fn ($width, $name) => UploadedFile::fake()->image($name, $width, 700))->values()->all()])->assertOk();
        }
        $page = $this->visit("/product/{$family->product_family_slug}")->assertOk();
        foreach (['front', 'back', 'size'] as $name) {
            $page->assertSee("{$name}-large.webp", false)->assertSee("{$name}-thumb.webp", false);
        }
        $this->assertSame(3, substr_count($page->getContent(), 'data-gallery-image'));
        $page->assertSee('srcset=', false);
    }

    public function test_lists_do_not_run_a_query_per_product(): void
    {
        $count = function (): int {
            app()->forgetScopedInstances();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/shop/wine')->assertOk();
            $this->get('/portal/products')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->product();
        $few = $count();
        foreach (range(1, 6) as $i) {
            $this->product();
        }
        $this->assertSame($few, $count());
    }
}
