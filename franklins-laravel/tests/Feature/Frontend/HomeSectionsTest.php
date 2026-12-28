<?php

namespace Tests\Feature\Frontend;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Option;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\User;
use App\Services\Media\MediaManager;
use App\Services\Media\SiteImages;
use App\Services\Settings\OptionService;
use Database\Seeders\BrandSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 11: the dynamic home page (tabs, order again, brands), collection and brand pages, and search
 * with live suggestions.
 */
class HomeSectionsTest extends TestCase
{
    use RefreshDatabase;

    private Department $spirits;

    private int $gtin = 81000000001;

    protected function setUp(): void
    {
        parent::setUp();
        $this->spirits = Department::factory()->create(['department_slug' => 'spirits', 'department_name' => 'Spirits']);
        foreach (['featured' => 'Featured', 'best-seller' => 'Best Seller', 'new-arrival' => 'New Arrival'] as $slug => $name) {
            ProductTag::create(['product_tag_name' => $name, 'product_tag_slug' => $slug, 'product_tag_is_active' => true]);
        }
    }

    public function test_the_about_section_shows_the_store_image_and_description_from_the_settings(): void
    {
        Storage::fake('public');
        $about = function (): string {
            app()->forgetScopedInstances();

            return Str::betweenFirst($this->get('/')->assertOk()->getContent(), 'aria-labelledby="about-title"', '</section>');
        };
        $photo = '<div class="ph ph--photo">[STORE PHOTO';
        $story = '<p class="lead">[YOUR STORY';

        $this->assertStringContainsString($photo, $about());
        $this->assertStringContainsString($story, $about());

        $this->assertStringContainsString('id="about-title">About Franklin&#039;s Wine and Spirits</h2>', $about());
        app(OptionService::class)->set('store_name', 'Corner <Shop>');
        $this->assertStringContainsString('id="about-title">About Corner &lt;Shop&gt;</h2>', $about());

        // Each has its own default.
        app(OptionService::class)->set('store_description', "  Family owned.\n<script>x</script>  ");
        $this->assertStringContainsString("<div class=\"lead rich-text\"><p>Family owned.<br>\n&lt;script&gt;x&lt;/script&gt;</p></div>", $about());
        $this->assertStringContainsString($photo, $about());

        app(OptionService::class)->set('store_description', '<h3>Since 1990</h3><p onclick="x()">Family <em>owned</em>.</p><script>x</script>');
        $this->assertStringContainsString('<div class="lead rich-text"><h3>Since 1990</h3><p>Family <em>owned</em>.</p></div>', $about());

        $media = app(MediaManager::class)->add(SiteImages::owner(), Option::STORE_IMAGE, UploadedFile::fake()->image('front.jpg', 1500, 1000));
        app(OptionService::class)->set('store_description', '  ');
        $html = $about();
        $this->assertStringContainsString('front-large.webp"', $html);
        $this->assertStringContainsString('front-banner.webp 1500w', $html);
        $this->assertStringNotContainsString('[STORE PHOTO', $html);
        $this->assertStringContainsString($story, $html);

        app(MediaManager::class)->remove(SiteImages::owner(), $media);
        $this->assertStringContainsString($photo, $about());
    }

    /** A published product with one size and a BottlePOS record; $tags are tag slugs on that size. */
    private function product(string $name, array $tags = [], array $family = [], float $price = 20, int $qty = 5, ?string $gtin = null): ProductItem
    {
        $model = ProductFamily::factory()->published()->create(array_merge([
            'department_id' => $this->spirits->department_id,
            'category_id' => null,
            'brand_id' => null,
            'product_family_name' => $name,
            'product_family_slug' => Str::slug($name),
        ], $family));

        $item = ProductItem::factory()->create([
            'product_family_id' => $model->product_family_id,
            'product_item_status' => ProductStatus::Published,
            'product_item_volume' => 750,
            'product_item_volume_unit' => 'ml',
            'product_item_gtin' => $gtin ?? '000'.$this->gtin++,
        ]);

        PosItem::factory()->create([
            'product_item_id' => $item->product_item_id,
            'pos_item_price' => $price,
            'pos_item_sale_price' => null,
            'pos_item_qty_on_hand' => $qty,
            'pos_item_is_active' => true,
        ]);

        if ($tags !== []) {
            $item->tags()->attach(ProductTag::whereIn('product_tag_slug', $tags)->pluck('product_tag_id'));
        }

        return $item;
    }

    private function brand(string $name, ?string $logo = null): Brand
    {
        return Brand::factory()->create(['brand_name' => $name, 'brand_slug' => Str::slug($name), 'brand_logo_img' => $logo]);
    }

    // Home page tabs and collections ------------------------------------------------------------------

    public function test_each_tab_shows_its_tagged_products(): void
    {
        $this->product('Tagged Featured', ['featured']);
        $this->product('Tagged Best', ['best-seller']);
        $this->product('Tagged New', ['new-arrival', 'featured']);
        $this->product('Not Tagged');

        $tabs = collect($this->get(route('home'))->assertOk()->viewData('tabs'))->keyBy('slug');

        $this->assertSame(['Tagged Featured', 'Tagged New'], array_column($tabs['featured']['cards'], 'name'));
        $this->assertSame(['Tagged Best'], array_column($tabs['best-sellers']['cards'], 'name'));
        $this->assertSame(['Tagged New'], array_column($tabs['new-arrivals']['cards'], 'name'));
    }

    public function test_tabs_leave_out_hidden_unsellable_and_inactive_tag_products(): void
    {
        $this->product('Shown', ['featured']);
        $this->product('Draft', ['featured'])->update(['product_item_status' => ProductStatus::Draft]);
        $this->product('Inactive Pos', ['featured'])->posItems()->update(['pos_item_is_active' => false]);
        $this->product('Sold Out', ['featured'], qty: 0);

        $names = array_column($this->get(route('home'))->viewData('tabs')[0]['cards'], 'name');
        $this->assertSame(['Shown', 'Sold Out'], $names); // sold out stays listed, last (D047)

        ProductTag::where('product_tag_slug', 'featured')->update(['product_tag_is_active' => false]);
        $this->assertSame([], $this->get(route('home'))->viewData('tabs')[0]['cards']);
    }

    public function test_tab_size_follows_the_limit_and_renders_cards(): void
    {
        config(['shop.home_tab_limit' => 3]);
        foreach (range(1, 5) as $i) {
            $this->product("Pick {$i}", ['featured']);
        }

        $html = $this->get(route('home'))->assertOk()
            ->assertSee('id="tab-featured"', false)
            ->assertSee('href="'.route('collections.show', 'featured').'" data-view-all', false)
            ->getContent();

        $this->assertCount(3, $this->get(route('home'))->viewData('tabs')[0]['cards']);
        $this->assertStringContainsString('Pick 1', $html);
        $this->assertStringNotContainsString('Pick 4', $html);
    }

    public function test_an_empty_tab_says_so(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('No best sellers right now.');
    }

    public function test_collection_pages_list_every_tagged_product_with_filters_and_pagination(): void
    {
        config(['shop.per_page' => 2]);
        $whiskey = $this->brand('Whiskey Co');
        $this->product('Alpha', ['featured'], ['brand_id' => $whiskey->brand_id], price: 10);
        $this->product('Bravo', ['featured'], price: 30);
        $this->product('Charlie', ['featured'], price: 50);
        $this->product('Delta');

        $this->get(route('collections.show', 'featured'))->assertOk()
            ->assertViewIs('frontend.shop.listing')
            ->assertSee('<h1 class="page-title">Featured</h1>', false)
            ->assertSee('3 products')
            ->assertSee('Alpha')->assertSee('Bravo')->assertDontSee('Charlie')
            ->assertSee('href="'.url('/collections/featured').'?page=2"', false);

        $this->get(route('collections.show', 'featured').'?brands=Whiskey+Co')->assertOk()
            ->assertSee('1 product')->assertSee('Alpha')->assertDontSee('Bravo');

        $this->get(route('collections.show', 'featured').'?sort=price-desc')
            ->assertSeeInOrder(['Charlie', 'Bravo']);

        $this->get(route('collections.show', 'best-sellers'))->assertOk()->assertSee('There are no best sellers products right now.');
        $this->get('/collections/not-a-collection')->assertNotFound();
    }

    // Order again -------------------------------------------------------------------------------------

    private function order(User $user, array $items, string $placedAt): Order
    {
        $order = Order::factory()->create(['user_id' => $user->getKey(), 'order_placed_at' => $placedAt]);
        foreach ($items as $item) {
            $order->items()->create([
                'product_item_id' => $item->product_item_id,
                'order_item_name' => $item->family->product_family_name,
                'order_item_unit_price' => 10,
                'order_item_regular_price' => 10,
                'order_item_quantity' => 1,
                'order_item_line_total' => 10,
            ]);
        }

        return $order;
    }

    public function test_order_again_is_hidden_for_guests_and_customers_without_orders(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Order again');
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()->assertDontSee('Order again');
    }

    /** The names in "Order again" on the home page, after checking the page shows one card for each. */
    private function orderAgainNames(User $user): array
    {
        $response = $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('Order again');
        $names = array_column($response->viewData('orderAgain'), 'name');
        $this->assertSame(count($names), substr_count($response->getContent(), '<article class="again-card">'));

        return $names;
    }

    public function test_order_again_shows_the_three_most_recently_ordered_products_once_each(): void
    {
        $user = User::factory()->create();
        $a = $this->product('Product A');
        $b = $this->product('Product B');
        $c = $this->product('Product C');
        $d = $this->product('Product D');
        $e = $this->product('Product E');
        $gone = $this->product('Gone');

        $this->order($user, [$c, $a], '2026-12-01 10:00:00');      // fourth product: left out
        $this->order($user, [$gone, $a, $b], '2026-12-10 10:00:00');
        $this->order($user, [$a, $d], '2026-12-20 10:00:00');       // newest
        $this->order(User::factory()->create(), [$e], '2026-12-21 10:00:00');  // someone else's
        $gone->update(['product_item_status' => ProductStatus::Hidden]);

        $this->assertSame(['Product A', 'Product D', 'Product B'], $this->orderAgainNames($user));

        $response = $this->get(route('home'))->assertSee(route('product.show', 'product-a').'?size=750ml', false);
        $this->assertSame('$20.00', $response->viewData('orderAgain')[0]['price']);
        $this->assertDatabaseCount('order_items', 8);
    }

    public function test_order_again_shows_a_product_bought_in_two_sizes_once_in_the_size_bought_last(): void
    {
        $user = User::factory()->create();
        $small = $this->product('Product A');
        $large = ProductItem::factory()->create([
            'product_family_id' => $small->product_family_id,
            'product_item_status' => ProductStatus::Published,
            'product_item_volume' => 1750,
            'product_item_volume_unit' => 'ml',
        ]);
        PosItem::factory()->create(['product_item_id' => $large->product_item_id, 'pos_item_is_active' => true, 'pos_item_price' => 35]);

        $this->order($user, [$small], '2026-12-10 10:00:00');
        $this->order($user, [$large, $small], '2026-12-20 10:00:00');

        $this->assertSame(['Product A'], $this->orderAgainNames($user));
        $this->assertSame($large->product_item_id, $this->get(route('home'))->viewData('orderAgain')[0]['item_id']);
    }

    public function test_order_again_looks_past_repeat_orders_for_other_products(): void
    {
        $user = User::factory()->create();
        $usual = $this->product('The Usual');
        $older = $this->product('Older Buy');

        $this->order($user, [$older], '2026-10-01 10:00:00');
        foreach (['2026-11-01', '2026-11-15', '2026-12-01', '2026-12-15'] as $day) {
            $this->order($user, [$usual], $day.' 10:00:00');
        }

        // Two different products in all: two cards, no repeats to fill the third place.
        $this->assertSame(['The Usual', 'Older Buy'], $this->orderAgainNames($user));
    }

    public function test_order_again_skips_a_long_run_of_products_no_longer_on_the_website(): void
    {
        $user = User::factory()->create();
        $this->order($user, [$this->product('Still Here')], '2026-10-01 10:00:00');
        $gone = array_map(fn (int $n) => $this->product("Gone {$n}", family: ['product_family_status' => ProductStatus::Draft]), range(1, 13));
        $this->order($user, $gone, '2026-12-01 10:00:00');

        $this->assertSame(['Still Here'], $this->orderAgainNames($user));
    }

    // Brands ------------------------------------------------------------------------------------------

    public function test_shop_by_brand_lists_brands_with_products_most_first(): void
    {
        $big = $this->brand('Big Brand', 'assets/img/logo.webp');
        $small = $this->brand('Small Brand');
        $empty = $this->brand('Empty Brand');
        $hidden = $this->brand('Hidden Brand');
        $this->product('Big 1', family: ['brand_id' => $big->brand_id]);
        $this->product('Big 2', family: ['brand_id' => $big->brand_id]);
        $this->product('Small 1', family: ['brand_id' => $small->brand_id]);
        $this->product('Hidden 1', family: ['brand_id' => $hidden->brand_id, 'product_family_status' => ProductStatus::Draft]);

        $brands = $this->get(route('home'))->assertOk()
            ->assertSee('<img class="brand-tile__logo" src="'.asset('assets/img/logo.webp').'" alt="Big Brand"', false)
            ->assertSeeInOrder(['<span class="brand-tile__name">', '<img class="brand-tile__logo"', '<span class="brand-tile__name">', 'Small Brand'], false)
            ->assertDontSee('Empty Brand')
            ->viewData('brands');

        $this->assertSame(['Big Brand', 'Small Brand'], array_column($brands, 'name'));
        $this->assertSame(route('brands.show', 'big-brand'), $brands[0]['url']);
    }

    public function test_brand_pages_list_the_brands_products(): void
    {
        $brand = $this->brand('Maker Co');
        $this->product('Maker Bourbon', family: ['brand_id' => $brand->brand_id]);
        $this->product('Other Bourbon');

        $this->get(route('brands.show', 'maker-co'))->assertOk()
            ->assertViewIs('frontend.shop.listing')
            ->assertSee('<h1 class="page-title">Maker Co</h1>', false)
            ->assertSee('Maker Bourbon')
            ->assertDontSee('Other Bourbon');

        $this->get('/brands/no-such-brand')->assertNotFound();
    }

    // Search ------------------------------------------------------------------------------------------

    public function test_search_matches_every_word_in_name_brand_or_category(): void
    {
        $brand = $this->brand('Buffalo Trace');
        $cat = Category::factory()->create(['department_id' => $this->spirits->department_id, 'category_name' => 'Whiskey', 'category_slug' => 'whiskey']);
        $this->product('Kentucky Straight Bourbon', family: ['brand_id' => $brand->brand_id, 'category_id' => $cat->category_id]);
        $this->product('Single Malt Scotch', family: ['category_id' => $cat->category_id]);
        $this->product('London Dry Gin');

        $names = fn (string $q) => collect($this->get(route('search', ['q' => $q]))->assertOk()->viewData('products')->items())->pluck('name')->all();

        $this->assertSame(['Kentucky Straight Bourbon'], $names('bourbon'));
        $this->assertSame(['Kentucky Straight Bourbon'], $names('buffalo bourbon'));   // brand + name
        $this->assertSame(['Kentucky Straight Bourbon', 'Single Malt Scotch'], $names('whiskey'));  // category
        $this->assertSame(['London Dry Gin'], $names('GIN'));                          // any case
        $this->assertSame([], $names('bourbon gin'));                                  // every word must match
        $this->assertSame([], $names('100%'));                                         // % is not a wildcard
    }

    public function test_header_search_has_a_hidden_loader_before_the_button(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['data-search-input', 'data-search-loader hidden', 'class="search__submit"'], false);
    }

    public function test_search_finds_a_barcode_with_leading_zeros(): void
    {
        $this->product('Barcode Bottle', gtin: '00080432400432');
        $this->product('Other Bottle');

        $this->get(route('search', ['q' => '080432400432']))->assertOk()
            ->assertSee('Barcode Bottle')->assertDontSee('Other Bottle');
    }

    public function test_search_results_page_keeps_the_query_in_filters_and_pages(): void
    {
        config(['shop.per_page' => 1]);
        $this->product('Gin One');
        $this->product('Gin Two');

        $this->get(route('search', ['q' => 'gin']))->assertOk()
            ->assertSee('Results for “gin”')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<input type="hidden" name="q" value="gin">', false)
            ->assertSee('href="'.url('/search').'?q=gin&amp;page=2"', false)
            ->assertSee('value="gin"', false);  // header box keeps the words

        $this->get(route('search'))->assertOk()->assertSee('Type at least 2 letters to search.');
        $this->get(route('search', ['q' => 'zzzz']))->assertOk()->assertSee('No products match “zzzz”.', false);
    }

    public function test_live_suggestions_return_matching_products_as_options(): void
    {
        config(['shop.suggestion_limit' => 2]);
        $this->product('Rye Whiskey One', price: 25);
        $this->product('Rye Whiskey Two');
        $this->product('Rye Whiskey Three');
        $this->product('Vodka');

        $response = $this->get(route('search.suggest', ['q' => 'rye']))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('role="option"', false)
            ->assertSee('data-href="'.route('product.show', 'rye-whiskey-one').'"', false)
            ->assertSee('$25.00')
            ->assertDontSee('Vodka');
        $this->assertSame(2, substr_count($response->getContent(), 'role="option"'));

        $this->get(route('search.suggest', ['q' => 'x']))->assertOk()->assertDontSee('role="option"', false);
        $this->get(route('search.suggest', ['q' => 'nothing']))->assertOk()->assertSee('No products match “nothing”.', false);
        $this->get(route('search.suggest').'?q[]=rye')->assertOk()->assertDontSee('role="option"', false);
    }

    public function test_live_suggestions_are_rate_limited(): void
    {
        foreach (range(1, 60) as $i) {
            $this->get(route('search.suggest', ['q' => 'ab']))->assertOk();
        }
        $this->get(route('search.suggest', ['q' => 'ab']))->assertStatus(429);
    }

    public function test_suggestions_run_a_fixed_number_of_queries(): void
    {
        $this->product('Query One');
        $count = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('search.suggest', ['q' => 'query']))->assertOk();

            return count(DB::getQueryLog());
        };
        $one = $count();
        foreach (range(2, 5) as $i) {
            $this->product("Query {$i}");
        }

        $this->assertSame($one, $count());
    }

    // Slider ------------------------------------------------------------------------------------------

    public function test_the_slider_partial_brings_its_markup_styles_and_script(): void
    {
        $this->assertFileExists(resource_path('views/frontend/partials/home/slider.blade.php'));

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-carousel>'));
        $this->assertStringContainsString('.hero__track {', $html);
        $this->assertStringContainsString('function initCarousel(root)', $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, '.hero__track {'));  // styles in <head>
        $this->assertStringNotContainsString('.hero__track', file_get_contents(public_path('assets/css/styles.css')));
        $this->assertStringNotContainsString('initCarousel', file_get_contents(public_path('assets/js/main.js')));
    }

    public function test_brand_logos_come_from_the_brand_logo_img_column(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('brands/acme.webp', 'x');

        $cases = [
            'Path' => ['assets/img/logo.webp', asset('assets/img/logo.webp')],
            'Slash' => ['/assets/img/logo.webp', asset('assets/img/logo.webp')],
            'Upload' => ['brands/acme.webp', Storage::disk('public')->url('brands/acme.webp')],
            'Address' => ['https://cdn.example.com/a.png', 'https://cdn.example.com/a.png'],
            'Missing' => ['brands/nope.webp', null],
            'Placeholder' => ['assets/img/placeholders/beer.svg', asset('assets/img/placeholders/beer.svg')],
        ];
        foreach ($cases as $name => [$logo]) {
            $this->product($name.' product', family: ['brand_id' => $this->brand($name, $logo)->brand_id]);
        }

        $brands = array_column($this->get(route('home'))->assertOk()->viewData('brands'), 'logo', 'name');

        foreach ($cases as $name => [, $url]) {
            $this->assertSame($url, $brands[$name], $name);
        }
    }

    public function test_seeding_brands_again_keeps_a_real_logo(): void
    {
        $this->seed(BrandSeeder::class);
        Brand::where('brand_slug', 'heineken')->update(['brand_logo_img' => 'brands/heineken.webp']);

        $this->seed(BrandSeeder::class);

        $this->assertSame('brands/heineken.webp', Brand::where('brand_slug', 'heineken')->value('brand_logo_img'));
        $this->assertSame('assets/img/placeholders/beer.svg', Brand::where('brand_slug', 'corona')->value('brand_logo_img'));
    }
}
