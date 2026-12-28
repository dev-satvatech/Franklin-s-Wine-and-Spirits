<?php

namespace Tests\Feature\Frontend;

use App\Models\Option;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\PermissionCatalog;
use App\Services\Settings\MaintenanceMode;
use App\Services\Settings\OptionService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Maintenance mode: the card on the Settings page and the page customers see while it is on. */
class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = 'class="maintenance__card"';

    /** @param  array<string, mixed>  $values */
    private function store(array $values): void
    {
        foreach ($values as $key => $value) {
            app(OptionService::class)->set($key, $value);
        }
    }

    public function test_the_website_is_open_while_it_is_off_or_was_never_set(): void
    {
        $this->get('/')->assertOk()->assertDontSee(self::PAGE, false);

        $this->seed(OptionSeeder::class);

        $this->assertFalse(app(OptionService::class)->get(MaintenanceMode::ENABLED));
        $this->get('/')->assertOk()->assertDontSee(self::PAGE, false);
    }

    public function test_every_customer_page_shows_the_maintenance_page_while_it_is_on(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->store([MaintenanceMode::ENABLED => true]);

        $urls = ['/', '/shop', '/shop/wine', '/product/test-ipa-1-sample-ipa-01', '/deals', '/search?q=beer', '/cart', '/checkout', '/events',
            '/weddings-and-parties', '/privacy-policy', '/notifications', '/login', '/register', '/account', '/no-such-page', '/no/such/page'];
        foreach ($urls as $url) {
            $response = $this->get($url)->assertStatus(503)->assertHeader('Retry-After', 3600)->assertSee(self::PAGE, false)->assertDontSee('site-header', false);
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'), $url);
        }
        $this->post('/cart')->assertStatus(503)->assertSee(self::PAGE, false);
        $this->postJson('/cart')->assertStatus(503)->assertExactJson(['message' => MaintenanceMode::DEFAULT_TITLE]);

        $this->store([MaintenanceMode::ENABLED => false]);
        $this->get('/')->assertOk()->assertSee('site-header', false);
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_the_admin_panel_and_its_forgotten_password_stay_open(): void
    {
        $this->seed(OptionSeeder::class);
        $this->store([MaintenanceMode::ENABLED => true]);

        $this->get('/portal/login')->assertOk()->assertDontSee(self::PAGE, false);
        $this->get('/portal/no-such-page')->assertNotFound();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/token')->assertOk();
        $this->get('/up')->assertOk();

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->get('/portal/dashboard')->assertOk();
        $this->get('/portal/settings')->assertOk();
    }

    public function test_an_admin_switches_it_on_and_off_on_the_settings_page(): void
    {
        $this->seed(OptionSeeder::class);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $id = fn (string $key) => Option::where('option_key', $key)->value('option_id');
        $save = fn (array $values) => $this->putJson('/portal/settings/options', ['options' => collect($values)->mapWithKeys(fn ($v, $k) => [$id($k) => $v])->all()]);

        $this->get('/portal/settings')->assertOk()->assertSeeInOrder(['Social links</h2>', 'Maintenance Mode</h2>', 'Page title', 'Page content', 'Contact email', 'Contact number'], false)
            ->assertSee('<textarea id="option-'.$id(MaintenanceMode::MESSAGE).'"', false);

        $save([
            MaintenanceMode::ENABLED => '1', MaintenanceMode::TITLE => 'New shelves <b>',
            MaintenanceMode::MESSAGE => "First line\r\nsecond line\r\n\r\nNext <script>alert(1)</script>",
            MaintenanceMode::EMAIL => 'help@example.com', MaintenanceMode::PHONE => '615-555-0100',
        ])->assertOk();
        auth('admin')->logout();

        $this->get('/')->assertStatus(503)
            ->assertSee('New shelves <b>')
            ->assertSee("<p>First line<br>\nsecond line</p>", false)
            ->assertSee('<p>Next &lt;script&gt;alert(1)&lt;/script&gt;</p>', false)
            ->assertSee('href="mailto:help@example.com"', false)
            ->assertSee('href="tel:+16155550100"', false)
            ->assertSee('(615) 555-0100');

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $save([MaintenanceMode::MESSAGE => '<p>Back <strong>Monday</strong></p><ul><li onclick="x()">New shelves</li></ul><iframe src="https://example.com"></iframe>'])->assertOk();
        auth('admin')->logout();
        $this->get('/')->assertStatus(503)->assertSee('<div class="maintenance__text rich-text"><p>Back <strong>Monday</strong></p><ul><li>New shelves</li></ul></div>', false);

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $save([MaintenanceMode::EMAIL => 'nope', MaintenanceMode::PHONE => 'call us', MaintenanceMode::TITLE => str_repeat('a', 121), MaintenanceMode::MESSAGE => str_repeat('a', 2001)])
            ->assertUnprocessable()->assertJsonCount(4, 'errors');

        $save([MaintenanceMode::ENABLED => '0'])->assertOk();
        auth('admin')->logout();
        $this->get('/')->assertOk();
    }

    public function test_staff_with_the_permission_use_the_website_as_normal(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->store([MaintenanceMode::ENABLED => true]);
        $bar = 'class="maintenance-bar"';
        $developer = Role::create(['name' => 'developer', 'label' => 'Developer']);
        $developer->givePermissionTo([PermissionCatalog::PORTAL, 'storefront.maintenance']);
        $person = User::factory()->create();
        $person->assignRole($developer);

        foreach ([$person, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user, 'admin');
            foreach (['/', '/shop/wine', '/product/test-ipa-1-sample-ipa-01', '/cart'] as $url) {
                $this->get($url)->assertOk()->assertSee($bar, false)->assertDontSee(self::PAGE, false);
            }
            $this->get('/no-such-page')->assertNotFound()->assertSee($bar, false);
        }

        // Without the permission, blocked, without the portal, or signed in on the website only.
        $this->actingAs(User::factory()->shopManager()->create(), 'admin')->get('/')->assertStatus(503);
        $person->forceFill(['user_blocked_at' => now()])->save();
        $this->actingAs($person->fresh(), 'admin')->get('/')->assertStatus(503);
        $person->forceFill(['user_blocked_at' => null])->save();
        $developer->revokePermissionTo(PermissionCatalog::PORTAL);
        $this->actingAs($person->fresh(), 'admin')->get('/')->assertStatus(503);
        auth('admin')->logout();
        $this->actingAs(User::factory()->admin()->create(), 'web')->get('/')->assertStatus(503);

        $this->store([MaintenanceMode::ENABLED => false]);
        $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/')->assertOk()->assertDontSee($bar, false);
    }

    /** With real sign-in and cookies: the session has to be started before the question who is there. */
    public function test_signing_in_to_the_portal_opens_the_website(): void
    {
        $this->seed(OptionSeeder::class);
        $this->store([MaintenanceMode::ENABLED => true]);
        $admin = User::factory()->admin()->create();

        $this->get('/')->assertStatus(503);
        $this->post('/portal/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect();
        $this->app['auth']->forgetGuards();
        foreach (['/', '/login'] as $url) {
            $this->get($url)->assertOk();
            $this->app['auth']->forgetGuards();
        }
        $this->get('/account')->assertRedirect('/login');
        $this->app['auth']->forgetGuards();
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_empty_texts_get_the_standard_ones_and_empty_contacts_are_left_out(): void
    {
        $this->store([MaintenanceMode::ENABLED => true, MaintenanceMode::TITLE => '', MaintenanceMode::MESSAGE => ' ', MaintenanceMode::EMAIL => '', MaintenanceMode::PHONE => '']);

        $this->get('/')->assertStatus(503)->assertSee(MaintenanceMode::DEFAULT_TITLE)->assertSee(MaintenanceMode::DEFAULT_MESSAGE)
            ->assertDontSee('Contact us')->assertDontSee('mailto:', false)->assertDontSee('tel:', false);
    }

    public function test_switching_works_at_once_with_the_cache_on(): void
    {
        $this->seed(OptionSeeder::class);
        $this->store(['cache_enabled' => true]);

        $this->get('/')->assertOk();
        $this->store([MaintenanceMode::ENABLED => true]);
        $this->get('/')->assertStatus(503);
        $this->store([MaintenanceMode::ENABLED => false]);
        $this->get('/')->assertOk();
    }

    public function test_the_migration_starts_switched_off_with_the_stores_own_contact_details(): void
    {
        $migration = require database_path('migrations/2026_12_28_140000_add_maintenance_settings.php');
        $this->assertSame(0, DB::table('options')->count());

        $this->store(['store_email' => 'store@example.com', 'store_phone' => '615-555-0199']);
        $migration->up();

        $this->assertSame(MaintenanceMode::defaults('store@example.com', '615-555-0199'), app(OptionService::class)->many(MaintenanceMode::KEYS));

        $migration->down();
        $this->assertSame(2, DB::table('options')->count());
    }
}
