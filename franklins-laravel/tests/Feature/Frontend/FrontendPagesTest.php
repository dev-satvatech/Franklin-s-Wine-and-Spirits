<?php

namespace Tests\Feature\Frontend;

use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4: every static HTML page now renders through a Blade view.
 *
 * Shop listings come from the database since Phase 9 (see ShopTest). The five sample-*
 * product pages are still PREVIEW data from config/catalog_preview.php.
 */
class FrontendPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, CategorySeeder::class]);
    }

    public function test_simple_pages_render_their_views(): void
    {
        $pages = [
            'home' => ['url' => route('home'), 'view' => 'frontend.pages.home'],
            'cart' => ['url' => route('cart'), 'view' => 'frontend.cart.index'],
            'party' => ['url' => route('party'), 'view' => 'frontend.pages.party'],
        ];

        foreach ($pages as $name => $page) {
            $this->get($page['url'])->assertOk()->assertViewIs($page['view']);
        }
    }

    public function test_every_department_and_category_renders_with_the_one_shop_template(): void
    {
        foreach (CategorySeeder::CATEGORIES as $department => $categories) {
            $this->get(route('shop.department', $department))->assertOk()->assertViewIs('frontend.shop.listing');

            foreach (array_keys($categories) as $name) {
                $this->get(route('shop.category', [$department, CategorySeeder::slug($name)]))
                    ->assertOk()
                    ->assertViewIs('frontend.shop.listing')
                    ->assertSee('<h1 class="page-title">'.e($name).'</h1>', false);
            }
        }

        foreach (['wine', 'thc'] as $department) {
            $this->get(route('shop.department', $department))->assertOk()->assertViewIs('frontend.shop.listing');
        }
    }

    public function test_every_preview_product_renders_with_the_one_product_template(): void
    {
        foreach (array_keys(config('catalog_preview.products')) as $slug) {
            $this->get(route('product.show', $slug))
                ->assertOk()
                ->assertViewIs('frontend.products.preview');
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

    public function test_guests_see_login_register_in_the_header_and_menu(): void
    {
        $html = $this->get(route('cart'))->assertOk()
            ->assertSee('<span class="header-action__label">Login/Register</span>', false)
            ->assertSee('<li><a href="'.route('login').'">Login/Register</a></li>', false)
            ->getContent();

        $this->assertStringContainsString('<a class="account-menu__link" href="'.route('login').'">', $html);
        $this->assertStringContainsString('<a class="account-menu__link" href="'.route('register').'">', $html);
        $this->assertStringNotContainsString('action="'.route('logout').'"', $html);
        $this->assertStringNotContainsString('href="'.route('account').'"', $html);
    }

    public function test_signed_in_customers_see_account_in_the_header_and_menu(): void
    {
        $this->actingAs(User::factory()->create())->get(route('cart'))->assertOk()
            ->assertSee('<a class="account-menu__link" href="'.route('account').'">', false)
            ->assertSee('<form method="post" action="'.route('logout').'">', false)
            ->assertDontSee('<a class="account-menu__link" href="'.route('register').'">', false)
            ->assertSee('<span class="header-action__label">Account</span>', false)
            ->assertSee('<li><a href="'.route('account').'">Account</a></li>', false)
            ->assertDontSee('Login/Register');
    }

    /** The address changes with the file, so a browser can't keep using an old copy. */
    public function test_pages_ask_for_the_current_stylesheet(): void
    {
        $this->get(route('cart'))->assertSee('assets/css/styles.css?v='.filemtime(public_path('assets/css/styles.css')), false);
    }

    public function test_checkout_with_an_empty_cart_goes_back_to_the_cart(): void
    {
        $this->get(route('checkout'))->assertRedirect(route('cart'));
        $this->get(route('order.confirmation', 'preview'))->assertNotFound();
    }

    public function test_page_scripts_exist_in_public_assets(): void
    {
        foreach (['main', 'category', 'product', 'order', 'party', 'boot'] as $script) {
            $this->assertFileExists(public_path("assets/js/{$script}.js"));
        }
    }
}
