<?php

namespace Tests\Feature\Frontend;

use App\Enums\ProductStatus;
use App\Models\CartItem;
use App\Models\Department;
use App\Models\Option;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreDetails;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 10c: footer store details from the options table, cart changes in the background (JSON), and the
 * themed sign-in and sign-up pages.
 */
class FooterCartAuthTest extends TestCase
{
    use RefreshDatabase;

    // Footer ------------------------------------------------------------------------------------------

    public function test_footer_shows_the_store_details_from_the_options_table(): void
    {
        $this->seed(OptionSeeder::class);

        $this->get(route('home'))->assertOk()
            ->assertSee('<p class="site-footer__name">Franklin&#039;s Wine and Spirits</p>', false)
            ->assertSee('<address>3961 Lebanon Road<br>Lebanon, TN 37087, US</address>', false)
            ->assertSee('<a class="site-footer__contact" href="tel:+16157844023">', false)
            ->assertSee('<span class="nowrap">(615) 784-4023</span>', false)
            ->assertSeeInOrder(['site-footer__contact', '#i-pin', '<address>', '#i-phone', '(615) 784-4023', '#i-mail', 'franklinswineandspirits<wbr>@gmail.com'], false)
            ->assertSee('href="mailto:franklinswineandspirits@gmail.com"', false);

        $options = app(OptionService::class);
        $options->set('store_name', 'Franklin Test Store');
        $options->set('store_address_line_1', '1 Main Street');
        $options->set('store_address_line_2', 'Suite 2');
        $options->set('store_phone', '615-555-0199');
        $options->set('store_email', 'hello@example.com');

        $this->get(route('cart'))->assertOk()
            ->assertSee('Franklin Test Store')
            ->assertSee('1 Main Street<br>Suite 2', false)
            ->assertSee('href="tel:+16155550199"', false)
            ->assertSee('(615) 555-0199')
            ->assertSee('href="mailto:hello@example.com"', false);
    }

    public function test_footer_falls_back_to_the_store_config_before_options_exist(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee(config('store.address'))
            ->assertSee('href="tel:+16157844023"', false)
            ->assertDontSee('mailto:', false);
    }

    public function test_footer_lists_the_open_departments_by_name_and_order(): void
    {
        $make = fn (string $slug, string $name, int $order, bool $active = true) => Department::factory()->create([
            'department_slug' => $slug, 'department_name' => $name, 'department_sort_order' => $order, 'department_is_active' => $active,
        ]);
        $make('wine', 'Fine Wine', 2);
        $make('cigars', 'Cigars & More', 1);
        $make('beer', 'Hidden Beer', 3, false);

        $footer = Str::after($this->get(route('cart'))->assertOk()->getContent(), '<footer class="site-footer">');
        $list = Str::betweenFirst($footer, 'id="footer-shop"', '</nav>');

        $this->assertStringContainsString('>Shop</h2>', $list);
        $this->assertSame(2, substr_count($list, '<li>'));
        $this->assertMatchesRegularExpression('#/shop/cigars">Cigars &amp; More</a>.*/shop/wine">Fine Wine</a>#s', $list);
    }

    public function test_footer_has_the_important_and_quick_links_copyright_and_card_icons(): void
    {
        $this->travelTo('2027-06-15 12:00:00');
        $footer = Str::after($this->get(route('cart'))->assertOk()->getContent(), '<footer class="site-footer">');
        $links = function (string $id) use ($footer) {
            preg_match_all('#<a href="([^"]*)">([^<]*)</a>#', Str::betweenFirst($footer, 'id="'.$id.'"', '</nav>'), $m);

            return array_combine(array_map(html_entity_decode(...), $m[2]), $m[1]);
        };

        $this->assertSame([
            'Accessibility' => url('/accessibility'),
            'Content Claim' => url('/content-claim'),
            'Privacy Policy' => url('/privacy-policy'),
            'Fulfillment Policy' => url('/fulfillment-policy'),
            'Return and Refund Policy' => url('/return-and-refund-policy'),
            'Terms and Conditions' => url('/terms-and-conditions'),
        ], $links('footer-important'));
        $this->assertSame([
            'Location & Hours' => route('home').'#visit',
            'Tastings & Events' => route('home').'#events',
            'Notifications' => url('/notifications'),
            'Our Deals' => url('/deals'),
            'Weddings and Parties' => url('/weddings-and-parties'),
            'Delivery & Shipping Claims' => url('/delivery-shipping-claims'),
        ], $links('footer-quick'));

        $this->assertStringContainsString('&copy; 2027 Franklin&#039;s Wine and Spirits. All rights reserved.', $footer);
        $this->assertStringContainsString('id="footer-quick">Quick links</h2>', $footer);
        $this->assertStringNotContainsString('You must be 21 or older', $footer);
        foreach (['Visa', 'Mastercard', 'American Express', 'Discover'] as $card) {
            $this->assertStringContainsString('role="img" aria-label="'.$card.'"', $footer);
        }
    }

    public function test_store_details_are_read_with_one_query_per_request(): void
    {
        $this->seed(OptionSeeder::class);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $details = app(StoreDetails::class);
        $details->all();
        $details->all();
        app(StoreDetails::class)->all();
        $queries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], '"options"') || str_contains($q['query'], '`options`'));

        $this->assertCount(1, $queries);
    }

    public function test_with_the_cache_flag_on_details_are_cached_and_refreshed_on_change(): void
    {
        config(['features.cache' => true, 'cache.default' => 'array']);
        $this->seed(OptionSeeder::class);
        $options = app(OptionService::class);

        $this->assertSame('Franklin\'s Wine and Spirits', $options->many(StoreDetails::KEYS)['store_name']);
        $this->assertTrue(Cache::has('options:store_name'));

        // Read from the cache: no query.
        DB::enableQueryLog();
        DB::flushQueryLog();
        $options->many(StoreDetails::KEYS);
        $this->assertCount(0, DB::getQueryLog());

        // A change through OptionService clears that key, so the next read is fresh.
        $options->set('store_name', 'New Name');
        $this->assertSame('New Name', $options->many(['store_name'])['store_name']);

        // A missing key is remembered as missing and still gets the default.
        $this->assertSame(['nope' => 'x'], $options->many(['nope'], 'x'));
        $this->assertSame(1, Option::where('option_key', 'store_name')->count());
    }

    public function test_phone_formats(): void
    {
        $this->assertSame('(615) 784-4023', StoreDetails::displayPhone('+1-615-784-4023'));
        $this->assertSame('+16157844023', StoreDetails::phoneHref('(615) 784-4023'));
        $this->assertSame('+44 20 7946 0000', StoreDetails::displayPhone('+44 20 7946 0000'));
    }

    // Cart in the background --------------------------------------------------------------------------

    private function addItem(string $name, float $price, int $qty = 10): CartItem
    {
        $department = Department::firstOrCreate(['department_slug' => 'spirits'], ['department_name' => 'Spirits', 'department_is_active' => true]);
        $family = ProductFamily::factory()->published()->create([
            'department_id' => $department->department_id, 'category_id' => null, 'brand_id' => null,
            'product_family_name' => $name, 'product_family_slug' => Str::slug($name),
        ]);
        $item = ProductItem::factory()->create([
            'product_family_id' => $family->product_family_id, 'product_item_status' => ProductStatus::Published,
            'product_item_volume' => 750, 'product_item_volume_unit' => 'ml', 'product_item_gtin' => null,
        ]);
        PosItem::factory()->create([
            'product_item_id' => $item->product_item_id, 'pos_item_price' => $price, 'pos_item_sale_price' => null,
            'pos_item_qty_on_hand' => $qty, 'pos_item_is_active' => true,
        ]);
        $this->postJson(route('cart.add'), ['product_item_id' => $item->product_item_id])->assertOk();

        return CartItem::latest('cart_item_id')->firstOrFail();
    }

    public function test_quantity_change_answers_with_json_and_the_new_cart_body(): void
    {
        $line = $this->addItem('Ajax Bourbon', 20);

        $this->patchJson(route('cart.update', $line->cart_item_id), ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Quantity updated.')
            ->assertJsonPath('count', 3)
            ->assertJsonPath('cart.item_count', 3)
            ->assertJsonPath('cart.subtotal.cents', 6000)
            ->assertJsonPath('cart.subtotal.text', '$60.00')
            ->assertJsonPath('cart.tax.cents', 585)
            ->assertJsonPath('cart.total.text', '$65.85')
            ->assertJsonPath('cart.lines.0.quantity', 3)
            ->assertJsonPath('cart.can_check_out', true)
            ->assertJsonStructure(['html']);

        $html = $this->patchJson(route('cart.update', $line->cart_item_id), ['quantity' => 2])->json('html');
        $this->assertStringContainsString('data-line-id="'.$line->cart_item_id.'"', $html);
        $this->assertStringContainsString('value="2" data-qty', $html);
        $this->assertStringContainsString('$43.90', $html);
    }

    public function test_quantity_over_stock_is_capped_and_said(): void
    {
        $line = $this->addItem('Few Left', 10, qty: 4);

        $this->patchJson(route('cart.update', $line->cart_item_id), ['quantity' => 9])
            ->assertOk()
            ->assertJsonPath('message', 'Only 4 can be ordered. Your cart has 4.')
            ->assertJsonPath('cart.lines.0.quantity', 4);
    }

    public function test_sold_out_and_invalid_quantities_are_refused_with_json(): void
    {
        $line = $this->addItem('Gone Soon', 10);
        $line->posItem->update(['pos_item_qty_on_hand' => 0]);

        $this->patchJson(route('cart.update', $line->cart_item_id), ['quantity' => 2])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'This item just sold out. Remove it to check out.')
            ->assertJsonPath('cart.can_check_out', false);

        $this->patchJson(route('cart.update', $line->cart_item_id), ['quantity' => 0])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Enter a quantity of 1 or more.');
    }

    public function test_removing_a_line_answers_with_json_and_an_empty_cart(): void
    {
        $line = $this->addItem('Remove Me', 10);

        $response = $this->deleteJson(route('cart.remove', $line->cart_item_id))
            ->assertOk()
            ->assertJsonPath('message', 'Remove Me removed from your cart.')
            ->assertJsonPath('count', 0)
            ->assertJsonPath('cart.lines', []);
        $this->assertStringContainsString('Your cart is empty.', $response->json('html'));

        $this->deleteJson(route('cart.remove', $line->cart_item_id))
            ->assertNotFound()
            ->assertJsonPath('message', 'That item is no longer in your cart.');
    }

    public function test_choosing_delivery_answers_with_the_new_totals(): void
    {
        $this->addItem('Delivery Total', 50);

        $this->postJson(route('cart.mode'), ['mode' => 'delivery'])
            ->assertOk()
            ->assertJsonPath('cart.mode', 'delivery')
            ->assertJsonPath('cart.delivery_fee.text', '$5.00')
            ->assertJsonPath('cart.total.text', '$59.88');

        $this->assertSame('delivery', session('cart.mode'));
        $this->postJson(route('cart.mode'), ['mode' => 'moon'])->assertStatus(422);
    }

    public function test_without_javascript_the_forms_still_redirect(): void
    {
        $line = $this->addItem('No Script', 10);

        $this->patch(route('cart.update', $line->cart_item_id), ['quantity' => 2])
            ->assertRedirect(route('cart'))->assertSessionHas('status', 'Quantity updated.');
        $this->post(route('cart.mode'), ['mode' => 'pickup'])->assertRedirect(route('cart'));
        $this->delete(route('cart.remove', $line->cart_item_id))->assertRedirect(route('cart'));
    }

    public function test_cart_page_has_the_region_the_script_updates(): void
    {
        $this->addItem('Region', 10);

        $this->get(route('cart'))->assertOk()
            ->assertSee('data-cart-region', false)
            ->assertSee('data-cart-status', false)
            ->assertSee('data-remove-form', false)
            ->assertSee('data-qty-form', false);
    }

    // Sign-in and sign-up pages -----------------------------------------------------------------------

    public function test_sign_in_and_sign_up_pages_use_the_themed_layout(): void
    {
        foreach (['login' => 'Welcome back to Franklin', 'register' => 'Join your neighborhood bottle shop'] as $route => $heading) {
            $this->get(route($route))->assertOk()
                ->assertSee('auth-page--split', false)
                ->assertSee('class="auth-aside"', false)
                ->assertSee($heading)
                ->assertSee('data-reveal hidden', false)
                ->assertSee(asset('assets/css/auth.css'), false);
        }

        $this->get(route('login'))->assertSee(route('password.request'), false);
        $html = $this->get(route('register'))->getContent();
        $this->assertSame(2, substr_count($html, 'data-reveal hidden'));
    }
}
