<?php

namespace Tests\Feature\Frontend;

use App\Enums\ProductStatus;
use App\Models\Department;
use App\Models\Option;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Settings\CacheSettings;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreHours;
use Carbon\CarbonImmutable;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 10d: store hours, delivery hours, holidays, map and directions from the options table (home Visit
 * section, top bar, checkout times), the /shop, /on-sale and /new-arrivals listings and the Z to A sort.
 */
class StoreInfoShopPagesTest extends TestCase
{
    use RefreshDatabase;

    private int $gtin = 82000000001;

    protected function setUp(): void
    {
        parent::setUp();
        // Monday 21 December 2026, noon in the store's time zone.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-21 12:00', 'America/Chicago'));
        $this->travelTo(CarbonImmutable::now());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function settings(): OptionService
    {
        return app(OptionService::class);
    }

    private function department(string $slug, string $name): Department
    {
        return Department::factory()->create(['department_slug' => $slug, 'department_name' => $name, 'department_is_active' => true]);
    }

    private function product(Department $department, string $name, float $price = 20, ?float $sale = null, array $tags = [], array $family = [], bool $active = true): ProductItem
    {
        $model = ProductFamily::factory()->published()->create(array_merge([
            'department_id' => $department->department_id,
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
            'product_item_gtin' => '000'.$this->gtin++,
        ]);

        PosItem::factory()->create([
            'product_item_id' => $item->product_item_id,
            'pos_item_price' => $price,
            'pos_item_sale_price' => $sale,
            'pos_item_qty_on_hand' => 5,
            'pos_item_is_active' => $active,
        ]);

        foreach ($tags as $slug) {
            $tag = ProductTag::firstOrCreate(['product_tag_slug' => $slug], ['product_tag_name' => Str::headline($slug), 'product_tag_is_active' => true]);
            $item->tags()->attach($tag->product_tag_id);
        }

        return $item;
    }

    /** Product names on a listing page, in page order. */
    private function names(string $html): array
    {
        preg_match_all('/class="product-card__name"[^>]*>\s*(?:<a[^>]*>)?\s*([^<]+?)\s*</', $html, $m);

        return $m[1];
    }

    // Settings and seeder --------------------------------------------------------------------------------------

    public function test_seeder_adds_the_new_settings_once_and_keeps_changed_values(): void
    {
        $this->seed(OptionSeeder::class);
        foreach (['store_holiday_dates', 'store_delivery_hours', 'store_map_embed_url', 'store_directions_url'] as $key) {
            $this->assertTrue($this->settings()->has($key), $key);
        }
        $this->assertSame([], $this->settings()->get('store_holiday_dates'));
        $this->assertSame('09:30', $this->settings()->get('store_delivery_hours')['monday']['open']);

        $this->settings()->set('store_directions_url', 'https://maps.example.com/franklins');
        $before = Option::count();
        $this->seed(OptionSeeder::class);

        $this->assertSame($before, Option::count());
        $this->assertSame('https://maps.example.com/franklins', $this->settings()->get('store_directions_url'));
    }

    public function test_hours_group_days_that_share_hours_and_show_closed_days(): void
    {
        $this->settings()->set('store_opening_hours', [
            'monday' => ['open' => '09:00', 'close' => '21:00'], 'tuesday' => ['open' => '09:00', 'close' => '21:00'],
            'wednesday' => ['open' => '09:00', 'close' => '21:00'], 'thursday' => ['open' => '09:00', 'close' => '21:00'],
            'friday' => ['open' => '09:00', 'close' => '22:00'], 'saturday' => ['open' => '09:00', 'close' => '22:00'],
            'sunday' => null,
        ]);

        $this->assertSame([
            ['days' => 'Mon to Thu', 'hours' => '9:00 AM to 9:00 PM'],
            ['days' => 'Fri and Sat', 'hours' => '9:00 AM to 10:00 PM'],
            ['days' => 'Sunday', 'hours' => 'Closed'],
        ], app(StoreHours::class)->rows('store'));
    }

    public function test_holidays_accept_a_list_or_one_date_per_line_and_skip_bad_lines(): void
    {
        $this->settings()->set('store_holiday_dates', "2026-12-25\n\nnot a date\n2026-02-30\n2027-01-01\n2026-12-25\n2026-11-26");
        $hours = app(StoreHours::class);

        $this->assertSame(['2026-11-26', '2026-12-25', '2027-01-01'], $hours->holidays());
        $this->assertSame([
            ['date' => '2026-12-25', 'label' => 'Fri, Dec 25, 2026'],
            ['date' => '2027-01-01', 'label' => 'Fri, Jan 1, 2027'],
        ], $hours->upcomingHolidays());
    }

    public function test_map_accepts_an_embed_address_or_iframe_code_and_nothing_else(): void
    {
        $embed = 'https://www.google.com/maps/embed?pb=!1m18!1m12';

        $this->assertSame($embed, StoreDetails::mapEmbedUrl($embed));
        $this->assertSame($embed.'&x=1', StoreDetails::mapEmbedUrl('<iframe src="'.$embed.'&amp;x=1" width="600" height="450" style="border:0;" allowfullscreen=""></iframe>'));
        $this->assertSame('', StoreDetails::mapEmbedUrl('https://evil.example.com/maps/embed'));
        $this->assertSame('', StoreDetails::mapEmbedUrl('http://www.google.com/maps/embed?pb=1'));
        $this->assertSame('', StoreDetails::mapEmbedUrl('javascript:alert(1)'));
        $this->assertSame('', StoreDetails::mapEmbedUrl('<iframe src="https://evil.example.com/"></iframe>'));
        $this->assertNull(StoreDetails::webUrl('javascript:alert(1)'));
    }

    // Home page Visit section ----------------------------------------------------------------------------------

    public function test_visit_section_shows_hours_holidays_map_and_directions_from_the_options_table(): void
    {
        $this->seed(OptionSeeder::class);
        $this->settings()->set('store_delivery_hours', ['monday' => ['open' => '11:00', 'close' => '20:00']]);
        $this->settings()->set('store_holiday_dates', ['2026-12-20', '2026-12-25']);
        $this->settings()->set('store_directions_url', 'https://www.google.com/maps/dir/?api=1&destination=Test+Store');

        $html = $this->get('/')->assertOk()->getContent();
        $visit = Str::after($html, 'id="visit"');

        $this->assertStringContainsString('<dt>Mon to Thu</dt><dd>9:00 AM to 9:00 PM</dd>', $visit);
        $this->assertStringContainsString('<dt>Sunday</dt><dd>10:00 AM to 7:00 PM</dd>', $visit);
        $this->assertStringContainsString('<dt>Monday</dt><dd>11:00 AM to 8:00 PM</dd>', $visit);
        $this->assertStringContainsString('<dt>Tue to Sun</dt><dd>Closed</dd>', $visit);
        $this->assertStringContainsString('<time datetime="2026-12-25">Fri, Dec 25, 2026</time>', $visit);
        $this->assertStringNotContainsString('datetime="2026-12-20"', Str::before($visit, 'id="sms"'));
        $this->assertStringContainsString('<iframe class="map-embed" src="https://www.google.com/maps?q=3961+Lebanon+Road,+Lebanon,+TN+37087&amp;output=embed"', $visit);
        $this->assertStringContainsString('href="https://www.google.com/maps/dir/?api=1&amp;destination=Test+Store"', $visit);
        $this->assertStringContainsString('3961 Lebanon Road<br>Lebanon, TN 37087', $visit);
    }

    public function test_visit_section_works_with_no_settings(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $visit = Str::before(Str::after($html, 'id="visit"'), 'id="sms"');

        $this->assertStringContainsString('<dt>Fri and Sat</dt><dd>9:00 AM to 10:00 PM</dd>', $visit);
        $this->assertStringContainsString('<dt>Fri and Sat</dt><dd>9:30 AM to 10:00 PM</dd>', $visit);
        $this->assertStringNotContainsString('Holiday closures', $visit);
        $this->assertStringNotContainsString('<iframe', $visit);
        $this->assertStringContainsString('ph--map', $visit);
        $this->assertStringContainsString('href="'.e(config('store.directions_url')).'"', $visit);
    }

    public function test_an_unsafe_map_or_directions_value_is_not_used(): void
    {
        $this->settings()->set('store_map_embed_url', '<iframe src="https://evil.example.com/x" onload="alert(1)"></iframe>');
        $this->settings()->set('store_directions_url', 'javascript:alert(1)');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('evil.example.com', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringNotContainsString('<iframe', $html);
    }

    public function test_the_home_page_reads_every_store_setting_in_one_query(): void
    {
        $this->seed(OptionSeeder::class);
        DB::enableQueryLog();
        $this->get('/')->assertOk();

        // Without the read of the cache switch, which every page does first (ApplyCacheSettings).
        $optionQueries = collect(DB::getQueryLog())->filter(fn ($q) => preg_match('/from ["`]options["`]/', $q['query']) && $q['bindings'] !== CacheSettings::KEYS);
        $this->assertCount(1, $optionQueries);
    }

    public function test_the_open_badge_is_beside_the_store_hours_title_and_not_in_the_top_bar(): void
    {
        $this->seed(OptionSeeder::class);
        $this->settings()->set('store_holiday_dates', ['2026-12-25']);
        $this->settings()->set('store_opening_hours', ['monday' => ['open' => '08:00', 'close' => '20:00']]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-store-status '));

        $head = Str::before(Str::after($html, 'class="info-card__head"'), '</div>');
        $this->assertStringContainsString('>Store hours</h3>', $head);
        $this->assertStringContainsString('data-store-status ', $head);
        $this->assertStringContainsString('data-timezone="America/Chicago"', $head);
        $this->assertStringContainsString('data-hours="{&quot;mon&quot;:[&quot;08:00&quot;,&quot;20:00&quot;]}"', $head);
        $this->assertStringContainsString('data-holidays="[&quot;2026-12-25&quot;]"', $head);

        $this->get('/shop')->assertOk()->assertDontSee('data-store-status', false);
    }

    // Top bar --------------------------------------------------------------------------------------------------

    public function test_topbar_uses_the_options_table(): void
    {
        $this->seed(OptionSeeder::class);
        $this->settings()->set('store_phone', '615-555-0199');
        $this->settings()->set('store_address_line_1', '12 Test Avenue');

        $html = $this->get('/shop')->assertOk()->getContent();
        $topbar = Str::before(Str::after($html, 'class="topbar"'), 'site-header__main');

        $this->assertStringContainsString('href="tel:+16155550199"', $topbar);
        $this->assertStringContainsString('(615) 555-0199', $topbar);
        $this->assertStringContainsString('12 Test Avenue, Lebanon, TN', $topbar);
        $this->assertStringNotContainsString('3961 Lebanon Road', $topbar);

        // The phone menu shows the same details.
        $this->assertStringContainsString('12 Test Avenue, Lebanon, TN', Str::after($html, 'id="mobile-menu"'));
    }

    public function test_the_promo_line_is_fixed_text_that_links_to_the_sms_sign_up(): void
    {
        foreach (['/', '/shop'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<a class="topbar__promo" href="'.route('home').'#sms">', false)
                ->assertSee('Get discounts by text. <span class="topbar__promo-cta">Sign up</span>', false);
        }
    }

    public function test_the_migration_removes_only_the_promo_options_and_can_be_undone(): void
    {
        $this->seed(OptionSeeder::class);
        $before = Option::pluck('option_key')->all();
        $this->settings()->set('topbar_promo_text', 'Text deals every week.');
        $this->settings()->set('topbar_promo_cta', 'Join');
        $migration = require database_path('migrations/2026_12_24_140000_remove_topbar_promo_options.php');

        $migration->up();
        $this->assertSame($before, Option::pluck('option_key')->all());

        $migration->down();
        $this->assertSame('Get discounts by text.', $this->settings()->get('topbar_promo_text'));
        $this->assertSame('Sign up', $this->settings()->get('topbar_promo_cta'));
    }

    // Checkout times -------------------------------------------------------------------------------------------

    public function test_checkout_times_use_the_saved_hours_and_skip_holidays(): void
    {
        $this->settings()->set('store_opening_hours', [
            'monday' => ['open' => '09:00', 'close' => '13:00'], 'tuesday' => ['open' => '09:00', 'close' => '13:00'],
            'wednesday' => ['open' => '09:00', 'close' => '13:00'],
        ]);
        $this->settings()->set('store_holiday_dates', ['2026-12-22']);

        $days = app(FulfilmentSlots::class)->days('pickup');

        $this->assertSame(['2026-12-21', '2026-12-23'], array_column($days, 'value'));
        $this->assertSame('12:45', last($days[0]['times'])['value']);
    }

    // /shop, /on-sale, /new-arrivals and sorting ---------------------------------------------------------------

    public function test_shop_lists_every_department_with_department_pills(): void
    {
        $wine = $this->department('wine', 'Wine');
        $beer = $this->department('beer', 'Beer');
        $off = Department::factory()->create(['department_slug' => 'hidden', 'department_is_active' => false]);
        $this->product($wine, 'Shop Merlot');
        $this->product($beer, 'Shop Lager');
        $this->product($off, 'Hidden Thing');

        $html = $this->get('/shop')->assertOk()->getContent();

        $this->assertSame(['Shop Lager', 'Shop Merlot'], $this->names($html));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/shop').'">', $html);
        $this->assertStringContainsString('class="style-pill style-pill--text" href="'.url('/shop/wine').'"', $html);
        $this->assertStringContainsString('class="style-pill style-pill--text" href="'.url('/shop/beer').'"', $html);
        $this->assertStringContainsString('2 products', $html);
    }

    public function test_shop_with_no_products_says_so(): void
    {
        $this->get('/shop')->assertOk()->assertSee('There are no products on the website right now.');
    }

    public function test_shop_paginates_and_keeps_the_sort(): void
    {
        config(['shop.per_page' => 2]);
        $wine = $this->department('wine', 'Wine');
        foreach (['Alpha', 'Bravo', 'Charlie'] as $name) {
            $this->product($wine, $name);
        }

        $page1 = $this->get('/shop?sort=name-desc')->assertOk()->getContent();
        $this->assertSame(['Charlie', 'Bravo'], $this->names($page1));
        $this->assertStringContainsString('href="'.url('/shop').'?sort=name-desc&amp;page=2"', $page1);
        $this->assertSame(['Alpha'], $this->names($this->get('/shop?sort=name-desc&page=2')->getContent()));
    }

    public function test_on_sale_lists_only_sizes_with_a_lower_sale_price(): void
    {
        $wine = $this->department('wine', 'Wine');
        $this->product($wine, 'Real Sale', 30, 24.99);
        $this->product($wine, 'No Sale', 30);
        $this->product($wine, 'Same Price', 30, 30);
        $this->product($wine, 'Inactive Sale', 30, 20, active: false);

        $html = $this->get('/on-sale')->assertOk()->getContent();

        $this->assertSame(['Real Sale'], $this->names($html));
        $this->assertStringContainsString('$24.99', $html);
        $this->assertStringContainsString('$30.00', $html);
        $this->assertStringContainsString('<title>On Sale | Franklin&#039;s Wine and Spirits</title>', $html);
    }

    public function test_on_sale_cards_price_the_size_that_is_on_sale(): void
    {
        $wine = $this->department('wine', 'Wine');
        $small = $this->product($wine, 'Two Sizes', 12);
        ProductItem::factory()->create([
            'product_family_id' => $small->product_family_id,
            'product_item_status' => ProductStatus::Published,
            'product_item_volume' => 1.5,
            'product_item_volume_unit' => 'L',
            'product_item_gtin' => '000'.$this->gtin++,
        ])->posItems()->create(PosItem::factory()->raw(['pos_item_price' => 30, 'pos_item_sale_price' => 25, 'pos_item_qty_on_hand' => 3]));

        $card = Str::after($this->get('/on-sale')->assertOk()->getContent(), 'Two Sizes');
        $this->assertStringContainsString('$25.00', Str::before($card, 'Choose size'));
        $this->assertStringContainsString('$30.00', Str::before($card, 'Choose size'));

        // The regular listing still starts from the cheapest size.
        $this->assertStringContainsString('$12.00', Str::before(Str::after($this->get('/shop')->getContent(), 'Two Sizes'), 'Choose size'));
    }

    public function test_on_sale_empty_state_and_redirect_from_the_collections_address(): void
    {
        $this->get('/on-sale')->assertOk()->assertSee('There are no products on sale right now.');
        $this->get('/collections/on-sale?sort=price-asc')->assertRedirect('/on-sale?sort=price-asc')->assertStatus(301);
    }

    public function test_new_arrivals_are_newest_first_unless_the_shopper_sorts(): void
    {
        $wine = $this->department('wine', 'Wine');
        $this->product($wine, 'Older Arrival', tags: ['new-arrival'], family: ['product_family_created_at' => now()->subDays(5)]);
        $this->product($wine, 'Newest Arrival', tags: ['new-arrival'], family: ['product_family_created_at' => now()->subDay()]);
        $this->product($wine, 'Not New', family: ['product_family_created_at' => now()]);

        $html = $this->get('/new-arrivals')->assertOk()->getContent();
        $this->assertSame(['Newest Arrival', 'Older Arrival'], $this->names($html));
        $this->assertMatchesRegularExpression('/<option value="newest"\s+selected/', $html);
        $this->assertStringNotContainsString('noindex', $html);

        $this->assertSame(['Newest Arrival', 'Older Arrival'], $this->names($this->get('/new-arrivals?sort=name-asc')->getContent()));
        $this->get('/collections/new-arrivals')->assertRedirect('/new-arrivals')->assertStatus(301);
    }

    public function test_header_links_to_on_sale_and_new_arrivals(): void
    {
        $html = $this->get('/on-sale')->getContent();

        $this->assertStringContainsString('href="'.route('on-sale').'" aria-current="page"', $html);
        $this->assertStringContainsString('href="'.route('new-arrivals').'"', $html);
    }

    public function test_wine_page_sorts_z_to_a_with_filters_and_pagination(): void
    {
        config(['shop.per_page' => 2]);
        $wine = $this->department('wine', 'Wine');
        foreach (['Apple Red', 'Berry Red', 'Cherry Red', 'Zinfandel White'] as $name) {
            $this->product($wine, $name, 30);
        }
        $this->product($wine, 'Expensive Red', 200);

        $html = $this->get('/shop/wine?price_range=%2430+to+%2460&sort=name-desc')->assertOk()->getContent();

        $this->assertStringContainsString('<option value="name-desc" selected>Name: Z to A</option>', $html);
        $this->assertSame(['Zinfandel White', 'Cherry Red'], $this->names($html));
        $this->assertStringContainsString('price_range=%2430%20to%20%2460&amp;sort=name-desc&amp;page=2', $html);
        $this->assertSame(['Berry Red', 'Apple Red'], $this->names($this->get('/shop/wine?price_range=%2430+to+%2460&sort=name-desc&page=2')->getContent()));
        // Existing sorts are unchanged.
        $this->assertSame(['Apple Red', 'Berry Red'], $this->names($this->get('/shop/wine?price_range=%2430+to+%2460&sort=name-asc')->getContent()));
    }
}
