<?php

namespace Tests\Feature\Frontend;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 9: shop listings from the database (filters, counts, sorting, pagination) and
 * product family pages with every size's own price and stock.
 */
class ShopTest extends TestCase
{
    use RefreshDatabase;

    private Department $wine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wine = Department::factory()->create(['department_slug' => 'wine', 'department_name' => 'Wine', 'department_description' => 'Wine from around the world.']);
    }

    /**
     * A published family with one published item per entry in $items. Each entry holds item columns
     * (without the product_item_ prefix) plus "price", "sale", "qty" and "active" for its POS record.
     * Details such as "abv" and "country" go to the family.
     */
    private function product(string $name, array $items, array $family = []): ProductFamily
    {
        $model = ProductFamily::factory()->published()->create(array_merge([
            'department_id' => $this->wine->department_id,
            'category_id' => null,
            'brand_id' => null,
            'product_family_name' => $name,
            'product_family_slug' => Str::slug($name),
        ], $family));

        foreach ($items as $i => $data) {
            $pos = ['price' => 10, 'sale' => null, 'qty' => 5, 'active' => true];
            foreach (array_keys($pos) as $key) {
                if (array_key_exists($key, $data)) {
                    $pos[$key] = $data[$key];
                    unset($data[$key]);
                }
            }

            $columns = ['product_item_status' => ProductStatus::Published, 'product_item_volume' => 750, 'product_item_volume_unit' => 'ml', 'product_item_sort_order' => $i];
            $details = array_intersect_key($data, array_flip(['abv', 'ibu', 'thc_mg', 'country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype', 'age_years']));
            $model->update(array_combine(array_map(fn ($key) => 'product_family_'.$key, array_keys($details)), $details));
            foreach (array_diff_key($data, $details) as $key => $value) {
                $columns['product_item_'.$key] = $value;
            }

            $item = ProductItem::factory()->create(array_merge(['product_family_id' => $model->product_family_id], $columns));

            if ($pos['price'] !== false) {
                PosItem::factory()->create([
                    'product_item_id' => $item->product_item_id,
                    'pos_item_price' => $pos['price'],
                    'pos_item_sale_price' => $pos['sale'],
                    'pos_item_qty_on_hand' => $pos['qty'],
                    'pos_item_is_active' => $pos['active'],
                ]);
            }
        }

        return $model;
    }

    /** Names of the listed families, in order. */
    private function names(string $query = '', array $filterNames = [], ?Category $category = null): array
    {
        $filters = ShopFilters::fromQueryString($query, array_column(config('shop.sort_options'), 0));
        $result = app(ShopQuery::class)->listing($this->wine, $category, $filters, $filterNames);

        return collect($result->products->items())->pluck('name')->all();
    }

    private function facet(string $name, string $query = ''): array
    {
        $filters = ShopFilters::fromQueryString($query, ['featured']);
        $options = app(ShopQuery::class)->listing($this->wine, null, $filters, [$name])->facets[$name];

        return collect($options)->mapWithKeys(fn ($o) => [$o[0] => $o[1]])->all();
    }

    public function test_only_published_products_with_an_active_pos_price_are_listed(): void
    {
        $this->product('Listed', [[]]);
        $this->product('Hidden family', [[]], ['product_family_status' => ProductStatus::Hidden]);
        $this->product('Draft item', [['status' => ProductStatus::Draft]]);
        $this->product('Inactive POS', [['active' => false]]);
        $this->product('No POS record', [['price' => false]]);

        $this->assertSame(['Listed'], $this->names());
    }

    public function test_category_pages_include_subcategories_and_unknown_slugs_404(): void
    {
        $red = Category::factory()->create(['department_id' => $this->wine->department_id, 'category_slug' => 'red', 'category_name' => 'Red', 'category_path' => 'red']);
        $pinot = Category::factory()->childOf($red)->create(['category_slug' => 'pinot', 'category_name' => 'Pinot']);
        $this->product('In red', [[]], ['category_id' => $red->category_id]);
        $this->product('In pinot', [[]], ['category_id' => $pinot->category_id]);
        $this->product('No category', [[]]);

        $this->assertSame(['In pinot', 'In red'], $this->names('', [], $red));

        $this->get('/shop/wine/red')->assertOk()->assertSee('In pinot')->assertSee('2 wines');
        $this->get('/shop/wine/nope')->assertNotFound();
        $this->get('/shop/nope')->assertNotFound();
    }

    public function test_each_filter_works_on_its_own(): void
    {
        $brand = Brand::factory()->create(['brand_name' => 'Acme']);
        $this->product('Match', [[
            'subtype' => 'Red', 'varietal' => 'Merlot', 'origin' => 'Old World', 'country' => 'France', 'state' => 'Bordeaux',
            'region' => 'Left Bank', 'abv' => 13.5, 'age_years' => 12, 'thc_mg' => 5, 'price' => 20,
        ]], ['brand_id' => $brand->brand_id]);
        $this->product('Other', [['price' => 80, 'volume' => 1500, 'pack_count' => 6, 'single_volume' => 12, 'single_volume_unit' => 'oz']]);

        $cases = [
            'subtype=Red', 'varietal=Merlot', 'style=Old%20World', 'brands=Acme', 'country=France', 'state=Bordeaux',
            'region=Left%20Bank', 'content=13.5%25', 'age=12%20years', 'strength=5mg', 'size=750ml', 'pack=Single',
            'price_range=%2415%20to%20%2430', 'max_price=30', 'min_price=10&max_price=25',
        ];
        foreach ($cases as $query) {
            $this->assertSame(['Match'], $this->names($query), $query);
        }

        $this->assertSame(['Other'], $this->names('pack=6-pack'));
        $this->assertSame(['Other'], $this->names('size=12oz'));
        $this->assertSame(['Other'], $this->names('min_price=50'));
        $this->assertSame(['Other'], $this->names('price_range=%2460%20to%20%24100'));
    }

    public function test_sizes_match_litres_and_millilitres_alike(): void
    {
        $this->product('Magnum', [['volume' => 1500, 'volume_unit' => 'ml']]);
        $this->product('Box', [['volume' => 3, 'volume_unit' => 'l']]);

        $this->assertSame(['Magnum'], $this->names('size=1.5L'));
        $this->assertSame(['Box'], $this->names('size=3L'));
        $this->assertSame(['1.5L' => 1, '3L' => 1], $this->facet('size'));
    }

    public function test_values_of_one_filter_are_or_and_different_filters_are_and(): void
    {
        $this->product('Red France', [['subtype' => 'Red', 'country' => 'France']]);
        $this->product('White France', [['subtype' => 'White', 'country' => 'France']]);
        $this->product('Red Italy', [['subtype' => 'Red', 'country' => 'Italy']]);

        $this->assertSame(['Red France', 'White France'], $this->names('subtype=Red&subtype=White&country=France'));
        $this->assertSame(['Red France', 'Red Italy', 'White France'], $this->names('subtype=Red&subtype=White'));
        $this->assertSame(['Red France'], $this->names('subtype%5B%5D=Red&country=France'));
    }

    public function test_a_family_matches_when_one_of_its_sizes_matches(): void
    {
        $this->product('Two sizes', [['price' => 10], ['price' => 40, 'volume' => 1500]]);

        $this->assertSame(['Two sizes'], $this->names('size=1.5L'));
        $this->assertSame(['Two sizes'], $this->names('min_price=30'));
    }

    public function test_filter_counts_apply_the_other_filters_but_not_their_own(): void
    {
        $this->product('A', [['subtype' => 'Red', 'country' => 'France']]);
        $this->product('B', [['subtype' => 'Red', 'country' => 'Italy']]);
        $this->product('C', [['subtype' => 'White', 'country' => 'France']]);
        $this->product('D', [['subtype' => 'N/A', 'country' => 'France']]);

        // Picking Red still offers White, with its own count; N/A is never offered.
        $this->assertSame(['Red' => 2, 'White' => 1], $this->facet('subtype', 'subtype=Red'));
        // Country counts follow the selected type.
        $this->assertSame(['France' => 1, 'Italy' => 1], $this->facet('country', 'subtype=Red'));
        // Counts are families, not items.
        $this->product('E', [['subtype' => 'Rosé'], ['subtype' => 'Rosé', 'volume' => 1500]]);
        $this->assertSame(1, $this->facet('subtype')['Rosé']);

        $prices = $this->facet('price_range');
        $this->assertSame(5, $prices['Under $15']);
        $this->assertSame(0, $prices['$15 to $30']);
    }

    public function test_sorting_and_sold_out_products_last(): void
    {
        $this->travel(-3)->days();
        $this->product('Banana', [['price' => 30]]);
        $this->travelBack();
        $this->product('Apple', [['price' => 20]]);
        $this->product('Cherry', [['price' => 10, 'sale' => 8]]);
        $this->product('Aardvark sold out', [['price' => 5, 'qty' => 0]]);
        $featured = ProductTag::factory()->create(['product_tag_slug' => 'featured', 'product_tag_name' => 'Featured']);
        ProductFamily::where('product_family_name', 'Cherry')->first()->items->first()->tags()->attach($featured);

        $this->assertSame(['Cherry', 'Apple', 'Banana', 'Aardvark sold out'], $this->names());
        $this->assertSame(['Cherry', 'Apple', 'Banana', 'Aardvark sold out'], $this->names('sort=price-asc'));
        $this->assertSame(['Banana', 'Apple', 'Cherry', 'Aardvark sold out'], $this->names('sort=price-desc'));
        $this->assertSame(['Apple', 'Banana', 'Cherry', 'Aardvark sold out'], $this->names('sort=name-asc'));
        $this->assertSame('Banana', $this->names('sort=newest')[2]);
        // An unknown sort falls back to Featured.
        $this->assertSame($this->names(), $this->names('sort=best-sellers'));
    }

    public function test_pagination_keeps_filters_and_sort(): void
    {
        config(['shop.per_page' => 2]);
        foreach (['A', 'B', 'C', 'D', 'E'] as $name) {
            $this->product('Red '.$name, [['subtype' => 'Red', 'country' => 'France']]);
        }
        $this->product('White', [['subtype' => 'White']]);

        $this->assertSame(['Red C', 'Red D'], $this->names('subtype=Red&page=2'));

        $html = $this->get('/shop/wine?subtype=Red&country=France&sort=name-asc&page=2')
            ->assertOk()
            ->assertSee('5 wines')
            ->getContent();

        $this->assertStringContainsString('/shop/wine?subtype=Red&amp;country=France&amp;sort=name-asc&amp;page=3"', $html);
        $this->assertStringContainsString('/shop/wine?subtype=Red&amp;country=France&amp;sort=name-asc"', $html); // page 1
        $this->assertStringContainsString('<option value="name-asc" selected', $html);
        $this->assertStringContainsString('name="subtype" value="Red" form="filters" checked', $html);
        $this->assertStringNotContainsString('name="subtype" value="White" form="filters" checked', $html);
    }

    /** Tags sizes of a product (all of them, or the one at $index). */
    private function tag(string $key, ProductFamily $family, ?int $index = null): ProductTag
    {
        $tag = ProductTag::where('product_tag_key', $key)->first()
            ?? ProductTag::factory()->create(['product_tag_slug' => $key, 'product_tag_name' => Str::headline($key), 'product_tag_is_active' => true]);
        $items = $family->items()->orderBy('product_item_sort_order')->get();
        foreach ($index === null ? $items : [$items[$index]] as $item) {
            $item->tags()->attach($tag);
        }

        return $tag;
    }

    /** The tag menu of a page: option value => label. */
    private function tagMenu(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<select id="tag-filter".*?<\/select>/s', $html, $menu), $url);
        preg_match_all('/<option value="([^"]*)"[^>]*>([^<]*)</', $menu[0], $options);

        return array_combine($options[1], $options[2]);
    }

    public function test_the_tag_filter_works_with_the_other_filters_and_the_sort(): void
    {
        $this->tag('best-seller', $this->product('Red best', [['subtype' => 'Red', 'price' => 30]]));
        $this->tag('best-seller', $this->product('White best', [['subtype' => 'White', 'price' => 10]]));
        $this->tag('award-winning', $this->product('Red award', [['subtype' => 'Red']]));
        $this->product('Red plain', [['subtype' => 'Red']]);

        $this->assertSame(['Red best', 'White best'], $this->names('tag=best-seller'));
        $this->assertSame(['White best', 'Red best'], $this->names('tag=best-seller&sort=price-asc'));
        $this->assertSame(['Red best'], $this->names('tag=best-seller&subtype=Red'));
        $this->assertCount(4, $this->names('tag='));
        // The counts of the other filters follow the tag.
        $this->assertSame(['Red' => 1, 'White' => 1], $this->facet('subtype', 'tag=best-seller'));
    }

    public function test_the_tag_filter_matches_the_tagged_size(): void
    {
        $this->tag('best-seller', $this->product('Two sizes', [[], ['volume' => 1500]]), 0);

        $this->assertSame(['Two sizes'], $this->names('tag=best-seller&size=750ml'));
        $this->assertSame([], $this->names('tag=best-seller&size=1.5L'));
    }

    public function test_the_tag_menu_lists_active_tags_from_the_database_on_every_listing(): void
    {
        $brand = Brand::factory()->create(['brand_name' => 'Acme', 'brand_slug' => 'acme']);
        $red = Category::factory()->create(['department_id' => $this->wine->department_id, 'category_slug' => 'red', 'category_name' => 'Red', 'category_path' => 'red']);
        $family = $this->product('Acme red', [['price' => 20, 'sale' => 15]], ['brand_id' => $brand->brand_id, 'category_id' => $red->category_id]);
        $this->tag('staff-pick', $family);
        $this->tag('new-arrival', $family);
        $this->tag('best-seller', $family);
        $this->tag('switched-off', $family)->update(['product_tag_is_active' => false]);
        ProductTag::factory()->create(['product_tag_slug' => 'unused', 'product_tag_name' => 'Unused']);

        $menu = ['' => 'All Tags', 'best-seller' => 'Best Seller', 'new-arrival' => 'New Arrival', 'staff-pick' => 'Staff Pick'];
        foreach (['/shop', '/shop/wine', '/shop/wine/red', '/brands/acme', '/search?q=acme', '/on-sale', '/new-arrivals', '/collections/best-sellers'] as $url) {
            $this->assertSame($menu, $this->tagMenu($url), $url);
            $tagged = $url.(str_contains($url, '?') ? '&' : '?').'tag=staff-pick';
            // With a tag chosen, the first option leads back to every product.
            $this->assertSame('All Tags', $this->tagMenu($tagged)['']);
            $this->get($tagged)->assertOk()->assertSee('Acme red')
                ->assertSee('<option value="staff-pick" selected>Staff Pick</option>', false);
        }
    }

    public function test_an_unknown_or_inactive_tag_is_ignored_and_a_selected_tag_stays_in_the_menu(): void
    {
        $this->tag('best-seller', $this->product('Red best', [['subtype' => 'Red']]));
        $this->tag('old', $this->product('White old', [['subtype' => 'White']]))->update(['product_tag_is_active' => false]);

        foreach (['nope', 'old'] as $key) {
            $this->get('/shop/wine?tag='.$key)->assertSee('2 wines')->assertDontSee('noindex', false);
        }

        $this->get('/shop/wine?tag=best-seller&subtype=White')->assertSee('0 wines')->assertSee('No products match these filters.')
            ->assertSee('<option value="best-seller" selected>Best Seller</option>', false);
    }

    public function test_pagination_and_search_keep_the_tag(): void
    {
        config(['shop.per_page' => 1]);
        foreach (['Merlot A', 'Merlot B', 'Malbec'] as $name) {
            $this->tag('best-seller', $this->product($name, [[]]));
        }
        $this->product('Merlot plain', [[]]);

        $this->get('/search?q=merlot&tag=best-seller&sort=name-desc')->assertOk()
            ->assertSee('2 products')->assertSee('Merlot B')->assertDontSee('Merlot plain')
            ->assertSee('/search?q=merlot&amp;tag=best-seller&amp;sort=name-desc&amp;page=2"', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_listing_page_shows_real_prices_and_states(): void
    {
        $this->product('Plain', [['price' => 12.5]]);
        $this->product('On sale', [['price' => 20, 'sale' => 15]]);
        $this->product('Sold out', [['price' => 9, 'qty' => 0]]);
        $this->product('Two sizes', [['price' => 10], ['price' => 18, 'volume' => 1500]]);

        $this->get('/shop/wine')
            ->assertOk()
            ->assertViewIs('frontend.shop.listing')
            ->assertSee('4 wines')
            ->assertSee('$12.50')
            ->assertSee('$15.00 <s class="product-card__was"><span class="visually-hidden">Regular price </span>$20.00</s>', false)
            ->assertSee('product-card__badge--sold-out', false)
            ->assertSee('<span class="product-card__from">From </span>$10.00', false)
            ->assertSee('2 sizes')
            ->assertSee('Wine from around the world.')
            ->assertDontSee('[PRICE]');
    }

    public function test_wine_style_pills_link_to_the_type_filter(): void
    {
        $this->get('/shop/wine')->assertOk()->assertSee('href="'.url('/shop/wine?subtype=Red').'"', false);
    }

    public function test_listing_runs_the_same_number_of_queries_for_more_products(): void
    {
        $count = function (): int {
            app()->forgetScopedInstances(); // each request starts without them outside tests
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/shop/wine')->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        $brand = Brand::factory()->create();
        for ($i = 0; $i < 2; $i++) {
            $this->product("First {$i}", [['subtype' => 'Red'], ['volume' => 1500]], ['brand_id' => $brand->brand_id]);
        }
        $few = $count();

        for ($i = 0; $i < 10; $i++) {
            $this->product("More {$i}", [['subtype' => 'White'], ['volume' => 1500]], ['brand_id' => Brand::factory()->create()->brand_id]);
        }

        $this->assertSame($few, $count());
    }

    public function test_product_page_shows_every_size_with_its_own_price_and_stock(): void
    {
        $brand = Brand::factory()->create(['brand_name' => 'Acme Cellars']);
        $this->product('Acme Merlot', [
            ['price' => 15, 'subtype' => 'Red', 'country' => 'France', 'abv' => 13.5],
            ['price' => 28, 'sale' => 25, 'volume' => 1500, 'qty' => 3],
            ['price' => 50, 'volume' => 3, 'volume_unit' => 'l', 'qty' => 0],
            ['price' => 99, 'volume' => 5, 'volume_unit' => 'l', 'status' => ProductStatus::Hidden],
        ], ['brand_id' => $brand->brand_id, 'product_family_description' => 'A soft red.']);
        $this->product('Acme Rosé', [['price' => 12]], ['brand_id' => $brand->brand_id]);

        $html = $this->get('/product/acme-merlot')
            ->assertOk()
            ->assertViewIs('frontend.products.show')
            ->assertSee('A soft red.')
            ->assertSee('Acme Cellars')
            ->assertSee('More from Acme Cellars')
            ->assertSee('Acme Rosé')
            ->assertDontSee('value="5L"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/value="750ml" checked[^>]*data-price="\$15\.00"[^>]*data-stock="in" data-max-qty="5"/s', $html);
        $this->assertMatchesRegularExpression('/value="1\.5L"[^>]*data-price="\$25\.00" data-was="\$28\.00"[^>]*data-stock="in" data-max-qty="3"/s', $html);
        $this->assertMatchesRegularExpression('/value="3L"[^>]*data-stock="out"/s', $html);
        $this->assertStringContainsString('"availability": "https://schema.org/OutOfStock"', $html);

        // ?size= opens the page on that size.
        $this->get('/product/acme-merlot?size=1.5L')
            ->assertOk()
            ->assertSee('data-stock="in" data-max-qty="3"', false)
            ->assertSee('<span data-was>$28.00</span>', false);

        $this->get('/product/acme-merlot?size=3L')->assertOk()->assertSee('data-product data-stock="out"', false);
    }

    public function test_product_page_hides_products_that_cannot_be_sold(): void
    {
        $this->product('Hidden one', [[]], ['product_family_status' => ProductStatus::Hidden]);
        $this->product('No price', [['price' => false]]);

        $this->get('/product/hidden-one')->assertNotFound();
        $this->get('/product/no-price')->assertNotFound();
    }

    public function test_preview_product_pages_still_render(): void
    {
        $this->get('/product/sample-bourbon')->assertOk()->assertViewIs('frontend.products.preview');
    }

    public function test_country_filter_shows_full_names_and_still_filters_by_code(): void
    {
        $this->product('Napa Red', [['country' => 'US']]);
        $this->product('Rioja Red', [['country' => 'ES']]);

        $html = $this->get('/shop/wine')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="country" value="US"[^>]*><span class="filter__label">United States<\/span>/', $html);
        $this->assertStringContainsString('<span class="filter__label">Spain</span>', $html);
        $this->assertStringNotContainsString('<span class="filter__label">US</span>', $html);
        $this->assertSame(['Napa Red'], $this->names('country=US'));
    }

    public function test_the_details_panel_shows_every_field_from_the_database(): void
    {
        $brand = Brand::factory()->create(['brand_name' => 'Acme']);
        $this->product('Hazy One', [
            ['subtype' => 'Ale', 'style' => 'IPA', 'origin' => 'Craft', 'brewery' => 'Acme Brewing', 'country' => 'US', 'state' => 'Tennessee',
                'container' => 'can', 'abv' => 6.5, 'ibu' => 45, 'pack_count' => 6, 'volume' => 72, 'volume_unit' => 'oz', 'single_volume' => 12, 'single_volume_unit' => 'oz'],
            ['container' => null, 'volume' => 22, 'volume_unit' => 'oz'],
        ], ['brand_id' => $brand->brand_id, 'product_family_tasting_notes' => 'Mango and pine.']);

        $response = $this->get('/product/hazy-one')->assertOk();

        $this->assertSame([
            'Type' => 'Ale', 'Style' => 'IPA', 'Origin' => 'Craft', 'Brand' => 'Acme', 'Brewery' => 'Acme Brewing',
            'Country' => 'United States', 'State' => 'Tennessee', 'Container' => 'Can', 'Bottle Size' => '12oz',
            'Alcohol (ABV)' => '6.5%', 'Bitterness (IBU)' => '45', 'Pack' => '6-pack',
        ], $response->viewData('details'));
        $response->assertSee('<dt>Bitterness (IBU)</dt><dd>45</dd>', false)
            ->assertSeeInOrder(['id="tasting-notes">Tasting Notes</h2>', 'Mango and pine.'], false);

        // The other size has the same product details, and the rows it has no value for are hidden.
        $other = $this->get('/product/hazy-one?size=22oz')->assertOk();
        $this->assertSame([
            'Type' => 'Ale', 'Style' => 'IPA', 'Origin' => 'Craft', 'Brand' => 'Acme', 'Brewery' => 'Acme Brewing',
            'Country' => 'United States', 'State' => 'Tennessee', 'Bottle Size' => '22oz',
            'Alcohol (ABV)' => '6.5%', 'Bitterness (IBU)' => '45', 'Pack' => 'Single',
        ], array_filter($other->viewData('details')));
        $this->assertMatchesRegularExpression('#<div data-detail="Container"\s+hidden\s*><dt>Container</dt><dd></dd></div>#', $other->getContent());
    }

    public function test_details_without_data_are_left_out(): void
    {
        $this->product('Ice', [['volume' => null, 'volume_unit' => null, 'container' => null, 'pack_note' => '10 lb bag']], ['product_family_tasting_notes' => null]);

        $response = $this->get('/product/ice')->assertOk()->assertDontSee('Tasting Notes')->assertDontSee('Brewery');

        $this->assertSame(['Size' => '10 lb bag', 'Pack' => 'Single'], $response->viewData('details'));
    }

    public function test_the_product_page_shows_the_tags_of_the_chosen_size_with_their_icons(): void
    {
        $family = $this->product('Tagged Merlot', [['volume' => 750], ['volume' => 1.5, 'volume_unit' => 'L'], ['volume' => 3, 'volume_unit' => 'L']]);
        $icon = fn (string $d) => '<svg viewBox="0 0 24 24"><path d="'.$d.'"/></svg>';
        $crown = ProductTag::factory()->create(['product_tag_name' => 'Featured', 'product_tag_icon' => $icon('M1 1'), 'product_tag_bg_color' => '#6f42c1', 'product_tag_text_color' => '#fff']);
        $cup = ProductTag::factory()->create(['product_tag_name' => 'Award <Winning>', 'product_tag_icon' => $icon('M2 2')]);
        $plain = ProductTag::factory()->create(['product_tag_name' => 'Local', 'product_tag_icon' => null]);
        $off = ProductTag::factory()->inactive()->create(['product_tag_name' => 'Switched off']);
        [$small, $large] = $family->items()->orderBy('product_item_sort_order')->get()->all();
        $small->tags()->attach([$crown->getKey(), $plain->getKey(), $off->getKey()]);
        $large->tags()->attach([$crown->getKey(), $cup->getKey()]);

        $response = $this->get('/product/tagged-merlot')->assertOk()->assertDontSee('Switched off')
            ->assertSee('style="background-color: #6f42c1; color: #fff"', false)->assertSee('<path d="M1 1"/>', false)->assertSee('<path d="M2 2"/>', false)->assertSee('Award <Winning>')
            ->assertSee('data-tag-ids="'.e(json_encode([$crown->getKey(), $cup->getKey()])).'"', false);
        $shown = fn ($response) => array_column(array_filter($response->viewData('tags'), fn ($tag) => $tag['shown']), 'name');
        $this->assertSame(['Featured', 'Local'], $shown($response));
        $this->assertSame(['Featured', 'Award <Winning>'], $shown($this->get('/product/tagged-merlot?size=1.5L')));
        $this->assertSame([], $shown($this->get('/product/tagged-merlot?size=3L')->assertSee('data-tags  hidden', false)));

        $this->product('Plain Merlot', [[]]);
        $this->get('/product/plain-merlot')->assertOk()->assertDontSee('pdp__tags', false);
    }

    public function test_product_cards_show_the_active_tags_of_every_size_with_their_icons(): void
    {
        $icon = fn (string $d) => '<svg viewBox="0 0 24 24" onload="alert(1)"><path d="'.$d.'"/></svg>';
        $crown = ProductTag::factory()->create(['product_tag_name' => 'Featured', 'product_tag_icon' => $icon('M1 1')]);
        $cup = ProductTag::factory()->create(['product_tag_name' => 'Award <Winning>', 'product_tag_icon' => $icon('M2 2')]);
        $plain = ProductTag::factory()->create(['product_tag_name' => 'Local', 'product_tag_icon' => null]);
        $off = ProductTag::factory()->inactive()->create(['product_tag_name' => 'Switched off']);
        $this->product('Plain Merlot', [[]]);
        $listing = '/shop/'.ProductFamily::first()->department->department_slug;
        $this->get($listing)->assertOk()->assertSee('Plain Merlot')->assertDontSee('product-card__tags', false);

        [$small, $large] = $this->product('Tagged Merlot', [['volume' => 750], ['volume' => 1.5, 'volume_unit' => 'L']])->items()->get()->all();
        $small->tags()->attach([$crown->getKey(), $plain->getKey(), $off->getKey()]);
        $large->tags()->attach([$crown->getKey(), $cup->getKey()]);

        $response = $this->get($listing)->assertOk()
            ->assertSee('<path d="M1 1"/>', false)->assertSee('<path d="M2 2"/>', false)->assertDontSee('alert(1)', false)
            ->assertDontSee('<Winning>', false)->assertDontSee('Switched off');
        // Each tag once, below the heart; one without an icon of its own has a plain tag shape.
        preg_match_all('#product-card__tag-name"><span>(.*?)</span>.*?<svg.*?</svg>#s', $response->getContent(), $tags);
        $this->assertSame(['Featured', 'Award &lt;Winning&gt;', 'Local'], $tags[1]);
        $response->assertSeeInOrder(['product-card__wish', 'product-card__tags', 'product-card__name'], false);
    }
}
