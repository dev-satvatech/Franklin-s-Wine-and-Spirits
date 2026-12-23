<?php

namespace Tests\Feature\Frontend;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The website's 404 page: resources/views/errors/404.blade.php. */
class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = "Oops! The page you're looking for could not be found.";

    public function test_unknown_addresses_and_missing_records_show_the_page_with_status_404(): void
    {
        foreach (['/no-such-page', '/no/such/page', '/shop/nope', '/product/nope', '/brands/nope', '/collections/nope', '/order/nope'] as $url) {
            $this->get($url)->assertNotFound()->assertSee(self::MESSAGE, false);
        }
    }

    public function test_it_has_the_site_header_and_footer_a_search_box_and_a_shop_link(): void
    {
        $html = $this->get('/no-such-page')
            ->assertSee('class="site-header"', false)
            ->assertSee('<footer', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->getContent();

        $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
        $this->assertStringContainsString('404', $main);
        $this->assertStringContainsString('action="'.route('search').'"', $main);
        $this->assertStringContainsString('name="q"', $main);
        $this->assertMatchesRegularExpression('~href="'.preg_quote(route('shop'), '~').'"[^>]*>.*?Shop Now~s', $main);

        // Two search boxes on the page, each with its own ids.
        foreach (['site-search', 'search-suggestions', 'page-search', 'page-search-suggestions'] as $id) {
            $this->assertSame(1, substr_count($html, ' id="'.$id.'"'), $id);
        }
    }

    public function test_the_header_knows_the_signed_in_customer_on_an_unknown_address(): void
    {
        // Signing in for real: actingAs() would work even if the session were not started.
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->app['auth']->forgetGuards();

        $this->get('/no-such-page')->assertNotFound()->assertSee('action="'.route('logout').'"', false);
    }

    public function test_background_requests_get_json_and_the_admin_panel_keeps_the_plain_page(): void
    {
        $this->getJson('/no-such-page')->assertNotFound()->assertJsonStructure(['message']);
        $this->get('/portal/no-such-page')->assertNotFound()->assertDontSee(self::MESSAGE, false)->assertDontSee('site-header', false);
    }
}
