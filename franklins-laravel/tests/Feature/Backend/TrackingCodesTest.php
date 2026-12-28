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

/** The "Google Analytics & Tracking" card on the Settings page, and its codes on the website (P526). */
class TrackingCodesTest extends TestCase
{
    use RefreshDatabase;

    private const ANALYTICS = <<<'HTML'
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-TEST123"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag('js', new Date());
          gtag('config', 'G-TEST123');
        </script>
        HTML;

    private const TAG_MANAGER = <<<'HTML'
        <!-- Google Tag Manager -->
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','GTM-TEST1');</script>
        <!-- End Google Tag Manager -->
        <!-- Google Tag Manager (noscript) -->
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TEST1" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <!-- End Google Tag Manager (noscript) -->
        HTML;

    private const FACEBOOK = <<<'HTML'
        <!-- Meta Pixel Code -->
        <script>
        !function(f,b,e,v,n,t,s){n=f.fbq=function(){};t=b.createElement(e);t.src=v}(window, document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '1234567890');
        fbq('track', 'PageView');
        </script>
        <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=1234567890&ev=PageView&noscript=1"/></noscript>
        <!-- End Meta Pixel Code -->
        HTML;

    /** @return array<string, string> */
    private function codes(array $changes = []): array
    {
        return [
            TrackingCodes::ANALYTICS => self::ANALYTICS, TrackingCodes::TAG_MANAGER => self::TAG_MANAGER, TrackingCodes::FACEBOOK => self::FACEBOOK,
            ...$changes,
        ];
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
        $this->get('/portal/settings')->assertOk()->assertSee('Google Analytics &amp; Tracking', false)
            ->assertSee('at the top of the &lt;head&gt; section', false)->assertSee('right after the opening &lt;body&gt; tag', false);

        $html = $this->putJson('/portal/settings/tracking', $this->codes())->assertOk()->assertJsonPath('message', 'Tracking codes saved.')->json('html');

        $this->assertStringContainsString(e(self::FACEBOOK), $html);
        $this->assertSame(self::TAG_MANAGER, app(OptionService::class)->get(TrackingCodes::TAG_MANAGER));
        $this->get('/portal/settings')->assertSee(self::ANALYTICS)->assertDontSee(self::ANALYTICS, false)
            ->assertDontSee('<code>tracking_', false); // not on a second card as well
        // The log says which codes were changed, not what is in them.
        Log::shouldHaveReceived('info')->withArgs(fn ($message, $context = []) => ($context['options'] ?? null) === TrackingCodes::KEYS)->once();

        $this->putJson('/portal/settings/tracking', $this->codes())->assertJsonPath('message', 'Nothing was changed.');
        $this->put('/portal/settings/tracking', $this->codes([TrackingCodes::FACEBOOK => '']))->assertRedirect('/portal/settings');
        $this->assertSame('', app(OptionService::class)->get(TrackingCodes::FACEBOOK));
    }

    public function test_the_codes_need_the_integrations_permission_too(): void
    {
        $this->store($this->codes());
        $this->actingAs($this->person('storefront.settings'), 'admin');
        $this->get('/portal/settings')->assertOk()->assertDontSee('tracking-card', false)->assertDontSee('G-TEST123');
        $this->putJson('/portal/settings/tracking', $this->codes())->assertForbidden();
        // Nor through the address that saves the other options.
        $id = Option::where('option_key', TrackingCodes::ANALYTICS)->value('option_id');
        $this->putJson('/portal/settings/options', ['options' => [$id => '<script>x()</script>']])->assertUnprocessable();
        $this->assertSame(self::ANALYTICS, app(OptionService::class)->get(TrackingCodes::ANALYTICS));

        $this->actingAs($this->person('storeback.integrations'), 'admin')->putJson('/portal/settings/tracking', $this->codes())->assertForbidden();
        $this->actingAs($this->person('storefront.settings', 'storeback.integrations'), 'admin')->putJson('/portal/settings/tracking', $this->codes())->assertOk();
    }

    public function test_every_code_is_on_a_customer_page_once_and_in_its_place(): void
    {
        $this->store($this->codes());

        foreach (['/', '/shop', '/cart', '/login', '/no-such-page'] as $page) {
            $html = $this->get($page)->getContent();
            [$head, $body] = explode('</head>', $html, 2);
            $this->assertStringStartsWith('<noscript><iframe', trim(preg_replace('~^\s*<body[^>]*>|<!--.*?-->~s', '', $body)), $page);

            foreach (['gtag/js?id=G-TEST123', 'gtm.js?id=', 'fbevents.js'] as $script) {
                $this->assertSame([1, 1], [substr_count($head, $script), substr_count($html, $script)], "{$page} {$script}");
            }
            foreach (['ns.html?id=GTM-TEST1', 'facebook.com/tr?id=1234567890'] as $image) {
                $this->assertSame([1, 1], [substr_count($body, $image), substr_count($html, $image)], "{$page} {$image}");
            }
            $this->assertStringNotContainsString('<noscript', $head);
            $this->assertTrue(strpos($head, 'gtag/js') < strpos($head, 'gtm.js') && strpos($head, 'gtm.js') < strpos($head, 'fbevents.js') && strpos($head, 'fbevents.js') < strpos($head, '<title>'), $page);
        }
    }

    public function test_an_empty_field_adds_nothing_and_one_code_works_alone(): void
    {
        $nothing = $this->get('/')->assertOk();
        foreach (['googletagmanager', 'fbevents'] as $word) {
            $nothing->assertDontSee($word, false);
        }

        $this->store([TrackingCodes::ANALYTICS => '', TrackingCodes::FACEBOOK => self::FACEBOOK]);
        $this->get('/')->assertSee('fbevents.js', false)->assertDontSee('googletagmanager', false);
    }

    public function test_the_admin_panel_and_pages_with_a_private_link_have_no_codes(): void
    {
        $this->store($this->codes());

        $this->get('/reset-password/secret-token?email=sam@example.com')->assertOk()
            ->assertDontSee('googletagmanager', false)->assertDontSee('facebook.com/tr', false)->assertSee('<meta name="referrer" content="no-referrer">', false);
        $this->get('/')->assertDontSee('content="no-referrer"', false);

        $this->get('/portal/login')->assertOk()->assertDontSee('googletagmanager', false);
        $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/portal/dashboard')->assertOk()->assertDontSee('googletagmanager', false);
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> field, code, part of the message */
    public static function wrongCodes(): array
    {
        return [
            'only the ID' => [TrackingCodes::ANALYTICS, 'G-TEST123', 'not only the ID'],
            'only a comment' => [TrackingCodes::ANALYTICS, '<!-- Google tag -->', 'not only the ID'],
            'text around the code' => [TrackingCodes::ANALYTICS, 'Paste this: '.self::ANALYTICS, 'not only the ID'],
            'script not closed' => [TrackingCodes::FACEBOOK, substr(self::FACEBOOK, 0, 150), 'Part of the code is missing'],
            'noscript not closed' => [TrackingCodes::TAG_MANAGER, strstr(self::TAG_MANAGER, '</noscript>', true), 'Part of the code is missing'],
            'comment not closed' => [TrackingCodes::ANALYTICS, self::ANALYTICS.'<!-- End', 'Part of the code is missing'],
            'other field' => [TrackingCodes::ANALYTICS, self::TAG_MANAGER, 'Google Tag Manager field'],
            'twice' => [TrackingCodes::FACEBOOK, self::FACEBOOK."\n".self::FACEBOOK, 'more than once'],
            'too long' => [TrackingCodes::FACEBOOK, '<script>'.str_repeat('x', TrackingCodes::MAX_LENGTH).'</script>', 'too long'],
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

    public function test_the_newer_one_part_code_and_a_domain_check_are_accepted(): void
    {
        $this->assertNull(TrackingCodes::problem(TrackingCodes::TAG_MANAGER, '<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-TEST1"></script><script>function gtag(){dataLayer.push(arguments);}</script>'));
        $this->assertNull(TrackingCodes::problem(TrackingCodes::FACEBOOK, '<meta name="facebook-domain-verification" content="abc" />'."\n".self::FACEBOOK));
    }
}
