<?php

namespace Tests\Feature\Backend;

use App\Models\Option;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\PermissionCatalog;
use App\Services\Settings\OptionService;
use App\Services\Settings\TrackingCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The "Global Scripts & Tracking" card on the Settings page, and its scripts on the website (P526, P527). */
class TrackingCodesTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = <<<'HTML'
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-TEST123"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag('config', 'G-TEST123');
        </script>
        <meta name="facebook-domain-verification" content="abc" />
        HTML;

    private const BODY_START = <<<'HTML'
        <!-- Google Tag Manager (noscript) -->
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TEST1" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <!-- End Google Tag Manager (noscript) -->
        HTML;

    private const BODY_END = <<<'HTML'
        <div id="chat-widget"></div>
        <script src="https://chat.example.com/widget.js" defer></script>
        HTML;

    /** @return array<string, string> */
    private function codes(array $changes = []): array
    {
        return [TrackingCodes::HEAD => self::HEAD, TrackingCodes::BODY_START => self::BODY_START, TrackingCodes::BODY_END => self::BODY_END, ...$changes];
    }

    private function store(array $codes): void
    {
        foreach ($codes as $key => $code) {
            app(OptionService::class)->set($key, $code);
        }
    }

    private function person(string ...$permissions): User
    {
        $role = Role::create(['name' => 'custom_'.uniqid(), 'label' => 'Custom', 'guard_name' => 'web']);
        $role->givePermissionTo([PermissionCatalog::PORTAL, ...$permissions]);

        return User::factory()->withRole($role->name)->create();
    }

    public function test_an_admin_saves_the_codes_and_sees_them_as_they_were_pasted(): void
    {
        Log::spy();
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->get('/portal/settings')->assertOk()->assertSee('Global Scripts &amp; Tracking', false)
            ->assertSee('at the top of the &lt;head&gt; section', false)->assertSee('right after the opening &lt;body&gt; tag', false)->assertSee('just before the closing &lt;/body&gt; tag', false);

        $html = $this->putJson('/portal/settings/tracking', $this->codes())->assertOk()->assertJsonPath('message', 'Scripts saved.')->json('html');

        $this->assertStringContainsString(e(self::BODY_END), $html);
        $this->assertSame(self::BODY_START, app(OptionService::class)->get(TrackingCodes::BODY_START));
        $this->get('/portal/settings')->assertSee(self::HEAD)->assertDontSee(self::HEAD, false)
            ->assertDontSee('<code>tracking_', false); // not on a second card as well
        // The log says which codes were changed, not what is in them.
        Log::shouldHaveReceived('info')->withArgs(fn ($message, $context = []) => ($context['options'] ?? null) === TrackingCodes::KEYS)->once();

        $this->putJson('/portal/settings/tracking', $this->codes())->assertJsonPath('message', 'Nothing was changed.');
        $this->put('/portal/settings/tracking', $this->codes([TrackingCodes::BODY_END => '']))->assertRedirect('/portal/settings');
        $this->assertSame('', app(OptionService::class)->get(TrackingCodes::BODY_END));
    }

    public function test_the_codes_need_the_integrations_permission_too(): void
    {
        $this->store($this->codes());
        $this->actingAs($this->person('storefront.settings'), 'admin');
        $this->get('/portal/settings')->assertOk()->assertDontSee('tracking-card', false)->assertDontSee('G-TEST123');
        $this->putJson('/portal/settings/tracking', $this->codes())->assertForbidden();
        // Nor through the address that saves the other options.
        $id = Option::where('option_key', TrackingCodes::HEAD)->value('option_id');
        $this->putJson('/portal/settings/options', ['options' => [$id => '<script>x()</script>']])->assertUnprocessable();
        $this->assertSame(self::HEAD, app(OptionService::class)->get(TrackingCodes::HEAD));

        $this->actingAs($this->person('storeback.integrations'), 'admin')->putJson('/portal/settings/tracking', $this->codes())->assertForbidden();
        $this->actingAs($this->person('storefront.settings', 'storeback.integrations'), 'admin')->putJson('/portal/settings/tracking', $this->codes())->assertOk();
    }

    public function test_every_field_is_on_a_customer_page_once_as_pasted_and_in_its_place(): void
    {
        $this->store($this->codes());

        foreach (['/', '/shop', '/cart', '/login', '/no-such-page'] as $page) {
            $html = $this->get($page)->getContent();
            foreach ($this->codes() as $key => $code) {
                $this->assertSame(1, substr_count($html, $code), "{$page} {$key}");
            }
            $this->assertMatchesRegularExpression('~<meta name="viewport"[^>]*>\s*'.preg_quote(self::HEAD, '~').'~', $html, $page);
            $this->assertMatchesRegularExpression('~<body[^>]*>\s*'.preg_quote(self::BODY_START, '~').'~', $html, $page);
            $this->assertMatchesRegularExpression('~'.preg_quote(self::BODY_END, '~').'\s*</body>~', $html, $page);
        }
    }

    public function test_an_empty_field_adds_nothing_and_one_field_works_alone(): void
    {
        $this->get('/')->assertOk()->assertDontSee('googletagmanager', false)->assertDontSee('chat-widget', false);

        $this->store([TrackingCodes::HEAD => '', TrackingCodes::BODY_END => self::BODY_END]);
        $this->get('/')->assertSee('chat-widget', false)->assertDontSee('googletagmanager', false);
    }

    public function test_the_admin_panel_and_pages_with_a_private_link_have_no_codes(): void
    {
        $this->store($this->codes());

        $this->get('/reset-password/secret-token?email=sam@example.com')->assertOk()
            ->assertDontSee('googletagmanager', false)->assertDontSee('chat-widget', false)->assertSee('<meta name="referrer" content="no-referrer">', false);
        $this->get('/')->assertDontSee('content="no-referrer"', false);

        $this->get('/portal/login')->assertOk()->assertDontSee('googletagmanager', false);
        $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/portal/dashboard')->assertOk()->assertDontSee('googletagmanager', false);
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> field, code, part of the message */
    public static function wrongCodes(): array
    {
        return [
            'only the ID' => [TrackingCodes::HEAD, 'G-TEST123', 'not only the ID'],
            'only a comment' => [TrackingCodes::HEAD, '<!-- Google tag -->', 'not only the ID'],
            'text before the code' => [TrackingCodes::BODY_END, 'Paste this: '.self::BODY_END, 'not only the ID'],
            'script not closed' => [TrackingCodes::HEAD, substr(self::HEAD, 0, 150), 'Part of the code is missing'],
            'noscript not closed' => [TrackingCodes::BODY_START, strstr(self::BODY_START, '</noscript>', true), 'Part of the code is missing'],
            'iframe not closed' => [TrackingCodes::BODY_END, '<iframe src="https://example.com">', 'Part of the code is missing'],
            'comment not closed' => [TrackingCodes::HEAD, self::HEAD.'<!-- End', 'Part of the code is missing'],
            'not for the head' => [TrackingCodes::HEAD, '<div>Chat</div>', 'can go in the head'],
            'iframe in the head' => [TrackingCodes::HEAD, self::HEAD.'<iframe src="https://example.com"></iframe>', 'can go in the head'],
            'twice in a field' => [TrackingCodes::BODY_END, self::BODY_END."\n".self::BODY_END, 'more than once'],
            'in two fields' => [TrackingCodes::BODY_END, self::HEAD, 'also in Global Head Scripts'],
            'too long' => [TrackingCodes::BODY_END, '<script>'.str_repeat('x', TrackingCodes::MAX_LENGTH).'</script>', 'too long'],
        ];
    }

    #[DataProvider('wrongCodes')]
    public function test_a_code_that_would_break_pages_or_count_twice_is_refused(string $field, string $code, string $message): void
    {
        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')
            ->putJson('/portal/settings/tracking', $this->codes([$field => $code]))->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertStringContainsString($message, $response->json("errors.{$field}.0"));
        $this->assertFalse(Option::whereIn('option_key', TrackingCodes::KEYS)->exists());
    }

    public function test_codes_from_the_old_fields_move_to_their_place(): void
    {
        $migration = require database_path('migrations/2026_12_28_150000_move_tracking_codes_to_global_scripts.php');
        $migration->up();
        $this->assertFalse(Option::where('option_key', 'like', 'tracking_%')->exists());

        $pixel = "<!-- Meta Pixel Code -->\n<script>fbq('init', '1');</script>";
        $image = '<noscript><img src="https://www.facebook.com/tr?id=1"/></noscript>';
        $this->store(['tracking_google_analytics' => self::HEAD, 'tracking_google_tag_manager' => "<script>gtm()</script>\n".self::BODY_START, 'tracking_facebook' => $pixel.$image]);
        $migration->up();

        $options = app(OptionService::class);
        $this->assertSame(self::HEAD."\n<script>gtm()</script>\n\n".$pixel, $options->get(TrackingCodes::HEAD));
        $this->assertSame(self::BODY_START."\n".$image, $options->get(TrackingCodes::BODY_START));
        $this->assertSame([], TrackingCodes::problems($this->codes([TrackingCodes::HEAD => $options->get(TrackingCodes::HEAD), TrackingCodes::BODY_START => $options->get(TrackingCodes::BODY_START)])));
        $this->assertSame(2, Option::where('option_key', 'like', 'tracking_%')->count());
    }
}
