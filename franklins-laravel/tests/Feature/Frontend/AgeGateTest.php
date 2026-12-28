<?php

namespace Tests\Feature\Frontend;

use App\Models\Option;
use App\Models\User;
use App\Services\Media\SiteImages;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The 21+ question on customer pages. Remembering the answer happens in the browser (age-gate.js). */
class AgeGateTest extends TestCase
{
    use RefreshDatabase;

    private const DIALOG = '<dialog class="age-gate"';

    public function test_every_kind_of_customer_page_asks_once_before_its_content(): void
    {
        $this->seed(OptionSeeder::class);

        $pages = [route('home'), route('shop'), route('deals'), route('search'), route('cart'), route('events'), route('party'),
            route('notifications'), route('login'), route('register'), route('policy', 'privacy-policy'), '/no-such-page'];
        foreach ($pages as $url) {
            $html = $this->get($url)
                ->assertSeeInOrder([self::DIALOG, 'Are you 21 years or older?', 'We only provide services to adults of legal drinking age.',
                    'Yes, I’m 21+', 'No, I’m under 21', 'assets/js/age-gate.js', 'class="site-header"'], false)
                ->getContent();
            $this->assertSame(1, substr_count($html, self::DIALOG), $url);
        }

        $this->actingAs(User::factory()->create())->get(route('account'))->assertOk()->assertSee(self::DIALOG, false);
    }

    public function test_the_admin_panel_does_not_ask(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertDontSee('age-gate', false);
        $this->get('/portal/no-such-page')->assertNotFound()->assertDontSee('age-gate', false);
    }

    public function test_the_number_of_days_comes_from_the_config(): void
    {
        $this->get(route('cart'))->assertSee('data-days="30"', false);
        config(['store.age_check_days' => 7]);
        $this->get(route('cart'))->assertSee('data-days="7"', false);
    }

    public function test_it_shows_the_logo_uploaded_in_the_admin_panel(): void
    {
        Storage::fake('public');
        $gateLogo = fn (): string => preg_match('/class="age-gate__logo" src="([^"]+)"/', $this->get(route('cart'))->getContent(), $m) ? $m[1] : '';
        $this->assertStringEndsWith('assets/img/logo.webp', $gateLogo());

        $this->actingAs(User::factory()->admin()->create(), 'admin')
            ->postJson('/portal/images/option/'.SiteImages::owner()->getKey().'/logo', ['images' => [UploadedFile::fake()->image('new-logo.png', 600, 200)]])
            ->assertSuccessful();
        app()->forgetScopedInstances();

        $this->assertStringContainsString('new-logo', $gateLogo());
        $this->assertSame(1, Option::where('option_key', Option::SITE_IMAGES)->count());
    }
}
