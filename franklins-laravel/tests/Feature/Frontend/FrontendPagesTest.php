<?php

namespace Tests\Feature\Frontend;

use Tests\TestCase;

/**
 * Phase 4: every static HTML page now renders through a Blade view.
 *
 * Shop and product content is PREVIEW data from config/shop.php and
 * config/catalog_preview.php until the catalog is built (Phase 6+).
 */
class FrontendPagesTest extends TestCase
{
    public function test_simple_pages_render_their_views(): void
    {
        $pages = [
            'home' => ['url' => route('home'), 'view' => 'frontend.pages.home'],
            'cart' => ['url' => route('cart'), 'view' => 'frontend.cart.index'],
            'checkout' => ['url' => route('checkout'), 'view' => 'frontend.checkout.index'],
            'order' => ['url' => route('order.confirmation', 'preview'), 'view' => 'frontend.orders.confirmation'],
            'party' => ['url' => route('party'), 'view' => 'frontend.pages.party'],
        ];

        foreach ($pages as $name => $page) {
            $this->get($page['url'])->assertOk()->assertViewIs($page['view']);
        }
    }

    public function test_every_preview_listing_renders_with_the_one_shop_template(): void
    {
        foreach (array_keys(config('shop.listings')) as $key) {
            $url = str_contains($key, '/')
                ? route('shop.category', explode('/', $key))
                : route('shop.department', $key);

            $this->get($url)
                ->assertOk()
                ->assertViewIs('frontend.shop.listing')
                ->assertSee(config("shop.listings.{$key}.title"), false);
        }
    }

    public function test_every_preview_product_renders_with_the_one_product_template(): void
    {
        foreach (array_keys(config('catalog_preview.products')) as $slug) {
            $this->get(route('product.show', $slug))
                ->assertOk()
                ->assertViewIs('frontend.products.show');
        }
    }

    public function test_unknown_shop_and_product_slugs_return_404(): void
    {
        $this->get('/shop/not-a-department')->assertNotFound();
        $this->get('/shop/wine/not-a-category')->assertNotFound();
        $this->get('/product/not-a-product')->assertNotFound();
    }

    public function test_category_strip_marks_the_current_department(): void
    {
        $this->get(route('shop.department', 'wine'))
            ->assertOk()
            ->assertSee('href="'.route('shop.department', 'wine').'" aria-current="page"', false);
    }

    public function test_shared_layout_parts_appear_once_per_page(): void
    {
        $html = $this->get(route('cart'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'class="skip-link"'));
        $this->assertSame(1, substr_count($html, asset('assets/css/styles.css')));
    }

    public function test_checkout_passes_the_confirmation_url_to_order_js(): void
    {
        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('data-confirmation-url="'.route('order.confirmation', 'preview').'"', false);
    }

    public function test_page_scripts_exist_in_public_assets(): void
    {
        foreach (['main', 'category', 'product', 'order', 'party', 'boot'] as $script) {
            $this->assertFileExists(public_path("assets/js/{$script}.js"));
        }
    }
}
