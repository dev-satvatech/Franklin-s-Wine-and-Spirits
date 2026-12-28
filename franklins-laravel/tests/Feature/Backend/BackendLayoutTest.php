<?php

namespace Tests\Feature\Backend;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackendLayoutTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string}> */
    public static function pages(): array
    {
        return ['login' => ['/portal/login'], 'dashboard' => ['/portal/dashboard'], 'my profile' => ['/portal/profile'], 'users' => ['/portal/users'], 'orders' => ['/portal/orders'], 'order' => ['/portal/orders/100001'], 'settings' => ['/portal/settings'], 'storeback setting' => ['/portal/storeback/setting'], 'integrations' => ['/portal/storeback/third-party-integrations'], 'hours' => ['/portal/hours'], 'banners' => ['/portal/pages'], 'banner form' => ['/portal/pages/banners/create'], 'pages' => ['/portal/pages?tab=pages'],
            'event inquiries' => ['/portal/event-inquiries'], 'claims' => ['/portal/delivery-claims']];
    }

    #[DataProvider('pages')]
    public function test_every_page_loads_only_admin_files_and_all_of_them_exist(string $path): void
    {
        Order::factory()->create(['order_number' => 100001]);
        if ($path !== '/portal/login') {
            $this->actingAs(User::factory()->admin()->create(), 'admin');
        }

        $html = $this->get($path)->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertStringContainsString('· Store Admin</title>', $html);
        $this->assertStringNotContainsString('assets/css/styles.css', $html);
        $this->assertStringNotContainsString('assets/js/main.js', $html);
        $this->assertStringNotContainsString('sample data', $html);

        preg_match_all('#(?:href|src)="'.preg_quote(url('/'), '#').'/(assets/[^"?]+)#', $html, $files);
        $this->assertGreaterThanOrEqual(5, count($files[1]));
        foreach ($files[1] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }

    public function test_the_menu_marks_the_current_page_and_switches_off_pages_that_are_not_built(): void
    {
        $this->actingAs(User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']), 'admin');

        $html = $this->get('/portal/orders')->assertOk()->assertSee('Morgan Reed')->getContent();

        $this->assertMatchesRegularExpression('#<a href="[^"]*/portal/orders" class="nav-link is-active"\s+aria-current="page"#', $html);
        $this->assertMatchesRegularExpression('#<a href="[^"]*/portal/dashboard" class="nav-link"#', $html);
        $this->assertMatchesRegularExpression('#<a href="[^"]*/portal/customers" class="nav-link"#', $html);
        $this->assertMatchesRegularExpression('#<a class="nav-link" role="link" aria-disabled="true"[^>]*>\s*<svg.*?</svg>\s*<span class="nav-link__label">POS sync</span>#s', $html);
        $this->assertStringNotContainsString('/admin/', str_replace('assets/img/admin/', '', $html));
    }

    public function test_the_catalog_menu_lists_its_links_in_order(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        $html = $this->get('/portal/dashboard')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<nav class="nav-group" aria-label="Catalog">.*?</nav>#s', $html, $menu));
        preg_match_all('#<span class="nav-link__label">(.*?)</span>#', $menu[0], $labels);
        $this->assertSame(['Products', 'Departments', 'Categories', 'Tags', 'Brands', 'Coupons', 'Reviews', 'POS sync'], $labels[1]);
    }

    public function test_storeback_is_below_storefront_with_its_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        $html = $this->get('/portal/storeback/setting')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<nav class="nav-group" aria-label="Storefront">.*?</nav>\s*(<nav class="nav-group" aria-label="Storeback">.*?</nav>)#s', $html, $menu));
        preg_match_all('#<span class="nav-link__label">(.*?)</span>#', $menu[1], $labels);
        $this->assertSame(['Setting', 'Emails', 'Third-Party Integrations', 'Login logs'], $labels[1]);
        // Only this page is marked, not the older Settings page.
        $this->assertSame(1, substr_count($html, 'class="nav-link is-active"'));
        $this->assertMatchesRegularExpression('#<a href="[^"]*/portal/storeback/setting" class="nav-link is-active"#', $html);
    }

    public function test_the_sections_of_the_side_menu_are_in_order(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        preg_match_all('#<nav class="nav-group" aria-label="(.*?)">#', $this->get('/portal/dashboard')->assertOk()->getContent(), $sections);
        $this->assertSame(['Overview', 'Catalog', 'Inquiries', 'Events', 'Notifications', 'Staff &amp; Roles', 'Storefront', 'Storeback'], $sections[1]);
    }
}
