<?php

namespace Tests\Feature\Backend;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Products, departments, categories and tags in the Admin Panel: lists, filters and edit pages (docs/catalog-admin.md). */
class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private Department $spirits;

    private Department $beer;

    private Category $whiskey;

    private Category $bourbon;

    protected function setUp(): void
    {
        parent::setUp();
        $this->spirits = Department::factory()->create(['department_name' => 'Spirits', 'department_slug' => 'spirits', 'department_sort_order' => 1]);
        $this->beer = Department::factory()->create(['department_name' => 'Beer', 'department_slug' => 'beer', 'department_sort_order' => 2]);
        $this->whiskey = Category::factory()->create(['department_id' => $this->spirits->department_id, 'category_name' => 'Whiskey', 'category_slug' => 'whiskey', 'category_path' => 'whiskey']);
        $this->bourbon = Category::factory()->childOf($this->whiskey)->create(['category_name' => 'Bourbon', 'category_slug' => 'bourbon']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    /** @param  list<array{0: float, 1: int}>  $sizes  price and stock of each size */
    private function product(string $name, array $data = [], array $sizes = [[20, 5]]): ProductFamily
    {
        $family = ProductFamily::factory()->published()->create($data + ['product_family_name' => $name, 'department_id' => $this->spirits->department_id, 'category_id' => null, 'brand_id' => null]);
        foreach ($sizes as [$price, $stock]) {
            $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => ProductStatus::Published]);
            PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => $price, 'pos_item_qty_on_hand' => $stock]);
        }

        return $family;
    }

    /** @return list<string> the names in the list */
    private function found(string $list, string $query = ''): array
    {
        return $this->get("/portal/{$list}?{$query}")->assertOk()->viewData('rows')->pluck('title')->all();
    }

    /** @return array<string, mixed> what the product form sends */
    private function productForm(ProductFamily $family, array $changes = []): array
    {
        return $changes + [
            'product_family_name' => $family->product_family_name, 'product_family_slug' => $family->product_family_slug,
            'product_family_status' => $family->product_family_status->value, 'department_id' => $family->department_id,
            'category_id' => $family->category_id, 'brand_id' => $family->brand_id,
        ];
    }

    /** @return array<string, mixed> */
    private function categoryForm(Category $category, array $changes = []): array
    {
        return $changes + [
            'category_name' => $category->category_name, 'category_sort_order' => 5, 'category_is_active' => 1,
            'department_id' => $category->department_id, 'parent_category_id' => $category->parent_category_id,
        ];
    }

    public function test_only_staff_can_open_the_pages(): void
    {
        $family = $this->product('Four Roses');
        $tag = ProductTag::factory()->create();
        $pages = ['products', "products/{$family->getKey()}", 'departments', "departments/{$this->beer->getKey()}", 'categories', "categories/{$this->bourbon->getKey()}", 'tags', "tags/{$tag->getKey()}", 'reviews'];

        foreach ([User::factory()->admin()->create(), User::factory()->shopManager()->create()] as $staff) {
            $this->actingAs($staff, 'admin');
            foreach ($pages as $page) {
                $this->get("/portal/{$page}")->assertOk();
            }
        }
        $this->get('/portal/products/999999')->assertNotFound();
        auth('admin')->logout();
        $this->get('/portal/products')->assertRedirect(route('admin.login'));
        $this->putJson("/portal/tags/{$tag->getKey()}", ['product_tag_name' => 'X'])->assertUnauthorized();
    }

    public function test_products_are_filtered_by_everything_together(): void
    {
        $tag = ProductTag::factory()->create();
        $a = $this->product('Four Roses', ['category_id' => $this->bourbon->category_id], [[20, 5], [60, 0]]);
        $a->items()->first()->tags()->attach($tag);
        $this->product('Jameson', ['category_id' => $this->whiskey->category_id, 'product_family_status' => ProductStatus::Draft], [[30, 0]]);
        $this->product('Bell’s Ale', ['department_id' => $this->beer->department_id, 'product_family_created_at' => now()->subYear()], [[9.99, 3]]);
        $this->product('Unlinked', [], [])->items()->create(['product_item_status' => 'published']);

        foreach ([
            'status=draft' => ['Jameson'],
            'department='.$this->beer->getKey() => ['Bell’s Ale'],
            'category='.$this->whiskey->getKey() => ['Four Roses', 'Jameson'],
            'category='.$this->bourbon->getKey() => ['Four Roses'],
            'category=none' => ['Bell’s Ale', 'Unlinked'],
            'tag='.$tag->getKey() => ['Four Roses'],
            'stock=in' => ['Bell’s Ale', 'Four Roses'],
            'stock=some_out' => ['Four Roses', 'Jameson'],
            'stock=out' => ['Jameson'],
            'stock=none' => ['Unlinked'],
            'min_price=25' => ['Four Roses', 'Jameson'],
            'min_price=25&max_price=50' => ['Jameson'],
            'max_price=9.99' => ['Bell’s Ale'],
            'date=custom&to='.now()->subMonth()->toDateString() => ['Bell’s Ale'],
            'status=published&stock=some_out&min_price=50' => ['Four Roses'],
            'status=nonsense&category[]=1&min_price=abc' => ['Bell’s Ale', 'Four Roses', 'Jameson', 'Unlinked'],
        ] as $query => $names) {
            $this->assertSame($names, $this->found('products', 'sort=name&'.$query), $query);
        }
    }

    public function test_the_price_filter_uses_the_sale_price_and_ignores_inactive_pos_items(): void
    {
        $sale = $this->product('Sale', [], [[50, 1]]);
        $sale->items()->first()->posItems()->update(['pos_item_sale_price' => 15]);
        $gone = $this->product('Gone', [], [[15, 1]]);
        $gone->items()->first()->posItems()->update(['pos_item_is_active' => false]);

        $this->assertSame(['Sale'], $this->found('products', 'max_price=16'));
        $this->assertSame([], $this->found('products', 'min_price=40'));
    }

    public function test_products_are_searched_and_sorted(): void
    {
        $this->product('Four Roses', ['brand_id' => Brand::factory()->create(['brand_name' => 'Kirin'])->getKey()], [[30, 9]]);
        $barcode = $this->product('Jameson', [], [[20, 1]]);
        $barcode->items()->first()->update(['product_item_gtin' => '00080432400395']);
        $pos = $this->product('100% Agave', [], [[40, 4]]);
        $pos->items()->first()->posItems()->update(['pos_item_bottlepos_id' => 'POS-77']);
        $this->product('Nowhere', [], []);

        foreach (['roses four' => ['Four Roses'], 'kirin' => ['Four Roses'], '080432400395' => ['Jameson'], 'POS-77' => ['100% Agave'], '100%' => ['100% Agave'], '%' => ['100% Agave'], 'zzz' => []] as $search => $names) {
            $this->assertSame($names, $this->found('products', 'q='.urlencode($search)), $search);
        }
        $this->assertSame(['Jameson', 'Four Roses', '100% Agave', 'Nowhere'], $this->found('products', 'sort=price'));
        $this->assertSame(['100% Agave', 'Four Roses', 'Jameson', 'Nowhere'], $this->found('products', 'sort=price_desc'));
        $this->assertSame(['Jameson', '100% Agave', 'Four Roses', 'Nowhere'], $this->found('products', 'sort=stock'));
    }

    public function test_lists_answer_with_json_and_suggest_from_three_characters(): void
    {
        $this->product('Four Roses');
        $this->assertStringContainsString('Four Roses', $this->getJson('/portal/products?status=published')->assertOk()->json('list'));
        $this->assertSame('', trim($this->getJson('/portal/products?q=fo&suggest=1')->json('html')));

        foreach (['products' => 'four', 'departments' => 'spir', 'categories' => 'bour'] as $list => $word) {
            $html = $this->getJson("/portal/{$list}?q={$word}&suggest=1")->assertOk()->json('html');
            $this->assertStringContainsString('role="option"', $html);
            $this->assertStringNotContainsString('suggest=1', $html);
        }
    }

    public function test_products_are_paged_with_their_filters_in_a_fixed_number_of_queries(): void
    {
        $queries = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/portal/products?status=published')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->product('One', [], [[5, 1], [6, 1]]);
        $queries(); // reads the permissions, once per test
        $few = $queries();
        foreach (range(1, 26) as $i) {
            $this->product("More {$i}", [], [[5, 1], [6, 1]]);
        }
        $this->assertSame($few, $queries());

        $page = $this->get('/portal/products?status=published')->assertSee('Showing 1–25 of 27 products')->viewData('rows');
        $this->assertStringContainsString('status=published', $page->nextPageUrl());
        $this->assertCount(2, $this->found('products', 'status=published&page=9'));
    }

    public function test_product_content_is_saved_and_shows_on_the_website(): void
    {
        $family = $this->product('Four Roses');
        $this->putJson("/portal/products/{$family->getKey()}", $this->productForm($family, [
            'product_family_name' => 'Four Roses <Bourbon>', 'product_family_slug' => 'four-roses-bourbon', 'category_id' => $this->bourbon->category_id,
            'product_family_description' => "Line one\r\nLine two",
        ]))->assertOk()->assertJson(['message' => 'Product saved'])->assertJsonFragment(['message' => 'Product saved']);

        $family->refresh();
        $this->assertSame("Line one\nLine two", $family->product_family_description);
        $this->assertSame($this->bourbon->category_id, $family->category_id);
        $this->get('/product/four-roses-bourbon')->assertOk()->assertSee('Four Roses &lt;Bourbon&gt;', false)
            ->assertSee("<p>Line one<br>\nLine two</p>", false);
    }

    public function test_a_product_description_keeps_simple_formatting_only(): void
    {
        $family = $this->product('Four Roses');
        $this->assertMatchesRegularExpression('/<textarea id="product_family_description"[^>]* data-rich-text/', $this->get("/portal/products/{$family->getKey()}")->assertOk()->getContent());
        $this->putJson("/portal/products/{$family->getKey()}", $this->productForm($family, [
            'product_family_description' => '<h2 style="color:red">Smooth</h2><p>Made in <b>Kentucky</b> &amp; aged</p><script>alert(1)</script>',
        ]))->assertOk();

        $this->assertSame('<h2>Smooth</h2><p>Made in <strong>Kentucky</strong> &amp; aged</p>', $family->refresh()->product_family_description);
        $this->get('/product/'.$family->product_family_slug)->assertOk()
            ->assertSee('<div class="pdp-more__text rich-text"><h2>Smooth</h2><p>Made in <strong>Kentucky</strong> &amp; aged</p></div>', false)
            ->assertSee('<meta name="description" content="Smooth Made in Kentucky &amp; aged">', false)
            ->assertSee('"description": "Smooth Made in Kentucky', false);
    }

    public function test_product_content_is_validated(): void
    {
        $family = $this->product('Four Roses');
        $taken = $this->product('Taken');
        $url = "/portal/products/{$family->getKey()}";

        foreach ([
            ['product_family_name' => ''], ['product_family_slug' => 'Not A Slug'], ['product_family_slug' => $taken->product_family_slug],
            ['product_family_status' => 'gone'], ['department_id' => 999], ['brand_id' => 999],
            ['department_id' => $this->beer->department_id, 'category_id' => $this->whiskey->category_id],
        ] as $bad) {
            $this->putJson($url, $this->productForm($family, $bad))->assertUnprocessable()->assertJsonValidationErrors(array_key_last($bad));
        }
        // Without JavaScript the form comes back with what was typed.
        $this->from($url)->put($url, $this->productForm($family, ['product_family_name' => 'Typed', 'product_family_slug' => '']))->assertRedirect($url);
        $this->get($url)->assertSee('value="Typed"', false)->assertSee('The slug field is required.');
        $this->assertSame('Four Roses', $family->fresh()->product_family_name);
    }

    public function test_a_size_and_its_tags_are_saved_but_never_bottlepos_data(): void
    {
        $family = $this->product('Four Roses', [], [[20, 5]]);
        $item = $family->items()->first();
        $tag = ProductTag::factory()->create(['product_tag_name' => 'Staff pick']);
        $form = [
            'product_item_status' => 'published', 'product_item_sort_order' => 3, 'product_item_pack_count' => 1, 'product_item_volume' => $item->product_item_volume,
            'product_item_volume_unit' => 'ml', 'product_item_container' => 'bottle', 'product_item_pack_note' => 'Gift box', 'tags' => [$tag->getKey()],
            'pos_item_price' => 1, 'pos_item_qty_on_hand' => 999, 'product_item_gtin' => '123', 'product_family_locked_fields' => [],
        ];
        $url = "/portal/products/{$family->getKey()}/sizes/{$item->getKey()}";

        $this->putJson($url, $form)->assertOk();
        $item->refresh();
        $this->assertEquals([20, 5], [$item->posItems()->first()->pos_item_price, $item->posItems()->first()->pos_item_qty_on_hand]);
        $this->assertNull($item->product_item_gtin);
        $this->assertSame(['Staff pick'], $item->tags()->pluck('product_tag_name')->all());
        // Only what changed is locked against enrichment.
        $this->assertEqualsCanonicalizing(['product_item_sort_order', 'product_item_pack_note'], $item->family->product_family_locked_fields);

        $this->putJson($url, ['product_item_pack_count' => 0, 'tags' => [999]] + $form)->assertJsonValidationErrors(['product_item_pack_count', 'tags.0']);
        $this->from('/portal/products')->put($url, ['product_item_pack_count' => 0] + $form)->assertSessionHasErrorsIn('item-'.$item->getKey(), 'product_item_pack_count');
        unset($form['tags']); // nothing ticked
        $this->putJson($url, $form)->assertOk();
        $this->assertSame(0, $item->tags()->count());
        $this->putJson("/portal/products/{$this->product('Other')->getKey()}/sizes/{$item->getKey()}", $form)->assertNotFound();
    }

    public function test_departments_are_listed_and_edited(): void
    {
        $this->product('Four Roses');
        $this->assertSame(['Spirits', 'Beer'], $this->found('departments'));
        $this->beer->update(['department_is_active' => false]);
        $this->assertSame(['Beer'], $this->found('departments', 'status=inactive'));

        $form = ['department_name' => 'Fine Spirits', 'department_sort_order' => 9, 'department_is_active' => 0, 'department_slug' => 'changed'];
        $this->putJson("/portal/departments/{$this->spirits->getKey()}", ['department_name' => ''] + $form)->assertJsonValidationErrors('department_name');
        $this->get('/shop/spirits')->assertOk();
        $this->putJson("/portal/departments/{$this->spirits->getKey()}", $form)->assertOk();

        $this->assertSame(['Fine Spirits', 'changed', false], array_values($this->spirits->fresh()->only(['department_name', 'department_slug', 'department_is_active'])));
        app()->forgetScopedInstances(); // a new request outside tests
        $this->get('/shop/spirits')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('href="'.url('/shop/spirits').'"', false)->assertDontSee('href="/shop/spirits"', false);
    }

    public function test_categories_are_listed_as_a_tree_and_filtered(): void
    {
        Category::factory()->create(['department_id' => $this->beer->department_id, 'category_name' => 'Ale', 'category_is_active' => false]);
        Category::factory()->create(['department_id' => $this->spirits->department_id, 'category_name' => 'Zubrowka', 'category_sort_order' => 1]);

        $this->assertSame(['Whiskey', 'Bourbon', 'Zubrowka', 'Ale'], $this->found('categories'));
        $this->assertSame(['Bourbon'], $this->found('categories', 'parent='.$this->whiskey->getKey()));
        $this->assertSame(['Ale'], $this->found('categories', 'status=inactive'));
        $this->assertSame(['Whiskey', 'Zubrowka'], $this->found('categories', 'parent=top&department='.$this->spirits->getKey()));
        $this->assertSame(['Whiskey', 'Bourbon'], $this->found('categories', 'q=whiskey'));
    }

    public function test_a_category_moves_under_a_parent_and_its_path_follows(): void
    {
        $rye = Category::factory()->create(['department_id' => $this->beer->department_id, 'category_slug' => 'rye', 'category_path' => 'rye']);
        $url = "/portal/categories/{$rye->getKey()}";

        $this->putJson($url, $this->categoryForm($rye, ['parent_category_id' => $this->whiskey->getKey()]))->assertJsonValidationErrors(['parent_category_id' => 'same department']);
        $this->putJson($url, $this->categoryForm($rye, ['department_id' => $this->spirits->getKey(), 'parent_category_id' => $this->bourbon->getKey()]))->assertJsonValidationErrors(['parent_category_id' => 'top-level']);
        $this->putJson($url, $this->categoryForm($rye, ['parent_category_id' => $rye->getKey()]))->assertJsonValidationErrors('parent_category_id');
        $this->putJson($url, $this->categoryForm($rye, ['department_id' => $this->spirits->getKey(), 'parent_category_id' => $this->whiskey->getKey()]))->assertOk();
        $this->assertSame('whiskey/rye', $rye->fresh()->category_path);

        // Leaving the parent out keeps it.
        $form = $this->categoryForm($rye->fresh(), ['category_name' => 'Rye']);
        unset($form['parent_category_id'], $form['department_id']);
        $this->putJson($url, $form)->assertOk();
        $this->assertSame(['whiskey/rye', $this->whiskey->getKey()], [$rye->fresh()->category_path, $rye->fresh()->parent_category_id]);

        $this->putJson($url, $this->categoryForm($rye, ['department_id' => $this->spirits->getKey(), 'parent_category_id' => '']))->assertOk();
        $this->assertSame('rye', $rye->fresh()->category_path);
    }

    public function test_a_category_with_products_or_subcategories_stays_where_it_is(): void
    {
        $this->product('Four Roses', ['category_id' => $this->bourbon->category_id]);
        $gin = Category::factory()->create(['department_id' => $this->spirits->department_id]);

        $this->putJson("/portal/categories/{$this->whiskey->getKey()}", $this->categoryForm($this->whiskey, ['parent_category_id' => $gin->getKey()]))->assertJsonValidationErrors(['parent_category_id' => 'subcategories']);
        foreach ([$this->whiskey, $this->bourbon] as $category) {
            $this->putJson("/portal/categories/{$category->getKey()}", $this->categoryForm($category, ['department_id' => $this->beer->getKey(), 'parent_category_id' => '']))->assertJsonValidationErrors('department_id');
        }
        $rootBourbon = Category::factory()->create(['department_id' => $this->beer->department_id, 'category_slug' => 'bourbon', 'category_path' => 'bourbon']);
        $this->putJson("/portal/categories/{$this->bourbon->getKey()}", $this->categoryForm($this->bourbon, ['parent_category_id' => '']))->assertJsonValidationErrors(['parent_category_id' => 'already has']);
        $this->assertSame('bourbon', $rootBourbon->fresh()->category_path);
    }

    public function test_an_inactive_category_leaves_the_website_but_its_products_stay(): void
    {
        $family = $this->product('Four Roses', ['category_id' => $this->whiskey->category_id]);
        $this->get('/shop/spirits/whiskey')->assertOk();
        $this->putJson("/portal/categories/{$this->whiskey->getKey()}", $this->categoryForm($this->whiskey, ['category_is_active' => 0]))->assertOk();

        app()->forgetScopedInstances(); // a new request outside tests
        $this->get('/shop/spirits/whiskey')->assertNotFound();
        foreach (['/', '/shop', '/shop/spirits', "/product/{$family->product_family_slug}"] as $page) {
            $this->assertStringNotContainsString('/shop/spirits/whiskey"', $this->get($page)->assertOk()->getContent(), $page);
        }
        $this->get('/shop/spirits')->assertSee('Four Roses');
    }

    public function test_tags_are_listed_and_edited(): void
    {
        $tag = ProductTag::factory()->create(['product_tag_name' => 'Featured', 'product_tag_slug' => 'featured']);
        ProductTag::factory()->create(['product_tag_name' => 'Old', 'product_tag_is_active' => false]);
        $family = $this->product('Four Roses', [], [[5, 1], [6, 1]]);
        $family->items->each(fn (ProductItem $item) => $item->tags()->attach($tag));

        $this->assertSame(1, $this->get('/portal/tags')->viewData('rows')->first()['products']);
        $this->assertSame(['Old'], $this->found('tags', 'status=inactive'));
        $this->assertSame(['Featured'], $this->found('tags', 'q=feat'));

        $url = "/portal/tags/{$tag->getKey()}";
        $form = ['product_tag_name' => 'Staff picks', 'product_tag_is_active' => 0, 'product_tag_icon' => '<svg viewBox="0 0 24 24" onload="alert(1)"><script>alert(1)</script><path d="M5 21h14" fill="#f00"/></svg>', 'product_tag_bg_color' => '#6f42c1', 'product_tag_text_color' => ''];
        $this->putJson($url, ['product_tag_icon' => '<i class="fas fa-crown"></i>', 'product_tag_bg_color' => 'red;position:fixed'] + $form)
            ->assertJsonValidationErrors(['product_tag_icon', 'product_tag_bg_color']);
        $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M5 21h14" fill="currentColor"/></svg>';
        $this->putJson($url, $form)->assertOk()->assertJsonPath('parts.icon', $icon);
        $this->assertSame($icon, $tag->fresh()->product_tag_icon);
        $this->get($url)->assertSee($icon, false);
        $this->assertSame(['Staff picks', 'featured', false], array_values($tag->fresh()->only(['product_tag_name', 'product_tag_slug', 'product_tag_is_active'])));
    }

    public function test_the_dashboard_links_open_the_same_products_it_counts(): void
    {
        $this->product('Out', ['category_id' => $this->whiskey->category_id], [[5, 0]]);
        $this->product('Hidden', ['product_family_status' => ProductStatus::Hidden], [[5, 0]]);
        $this->product('No category');

        $page = $this->get('/portal/dashboard')->assertOk();
        foreach (['stock=some_out' => ['Out'], 'image=missing' => ['No category', 'Out'], 'category=none' => ['No category']] as $filter => $names) {
            $page->assertSee(e('/portal/products?status=published&'.$filter), false);
            $this->assertSame($names, $this->found('products', 'sort=name&status=published&'.$filter));
        }
    }

    public function test_the_country_is_chosen_by_name_and_saved_as_a_code(): void
    {
        $family = $this->product('Four Roses', ['product_family_country' => 'US']);
        $page = "/portal/products/{$family->getKey()}";

        $html = $this->get($page)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<select id="product_family_country"[^>]*data-search-select=""/', $html);
        $this->assertMatchesRegularExpression('/<option value="US"\s+selected\s*>United States</', $html);
        $this->assertMatchesRegularExpression('/<option value="IN"\s*>India</', $this->get('/portal/products/create')->getContent());

        $this->putJson($page, $this->productForm($family, ['product_family_country' => 'GB']))->assertOk();
        $this->assertSame('GB', $family->fresh()->product_family_country);
        $this->assertMatchesRegularExpression('/<option value="GB"\s+selected\s*>United Kingdom</', $this->get($page)->getContent());
        foreach (['United Kingdom', 'gb', 'ZZ', ['GB', 'US']] as $wrong) {
            $this->putJson($page, $this->productForm($family, ['product_family_country' => $wrong]))->assertJsonValidationErrors('product_family_country');
        }
        $this->putJson($page, $this->productForm($family, ['product_family_country' => '']))->assertOk();
        $this->assertNull($family->fresh()->product_family_country);
    }

    public function test_a_country_typed_before_there_was_a_list_is_not_lost(): void
    {
        $values = ['france' => 'FR', 'U.S.A.' => 'US', 'uk' => 'GB', 'Åland islands' => 'AX', 'Scotland' => 'Scotland', 'IT' => 'IT'];
        $families = array_map(fn (string $old) => $this->product($old, ['product_family_country' => $old]), array_keys($values));

        // Also before the migration, the page shows the country and saving keeps it.
        $this->get("/portal/products/{$families[0]->getKey()}")->assertOk()->assertSee('France');

        (require database_path('migrations/2026_12_31_110000_store_product_countries_as_codes.php'))->up();
        $this->assertSame(array_values($values), array_map(fn (ProductFamily $family) => $family->fresh()->product_family_country, $families));

        $scotch = $families[4];
        $page = "/portal/products/{$scotch->getKey()}";
        $this->get($page)->assertSee('>Scotland</option>', false);
        $this->putJson($page, $this->productForm($scotch, ['product_family_country' => 'Scotland']))->assertOk();
        $this->assertSame('Scotland', $scotch->fresh()->product_family_country);
    }
}
