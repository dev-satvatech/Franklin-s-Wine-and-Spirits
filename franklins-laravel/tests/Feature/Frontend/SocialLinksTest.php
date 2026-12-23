<?php

namespace Tests\Feature\Frontend;

use App\Models\Option;
use App\Models\User;
use App\Services\Settings\OptionService;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The social media icons in the footer (P370). */
class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OptionSeeder::class);
    }

    public function test_without_links_there_are_no_icons(): void
    {
        $this->get('/')->assertOk()->assertDontSee('site-footer__social', false);
    }

    public function test_a_link_saved_on_the_settings_page_shows_its_icon_below_the_email(): void
    {
        $id = fn (string $key) => Option::where('option_key', $key)->value('option_id');
        $this->actingAs(User::factory()->admin()->create(), 'admin')
            ->putJson('/portal/settings/options', ['options' => [$id('social_x') => 'https://x.com/franklins', $id('social_facebook') => 'https://facebook.com/franklins']])->assertOk();

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['site-footer__email', 'site-footer__social', 'href="https://facebook.com/franklins"', 'Facebook (opens in a new tab)', 'href="https://x.com/franklins"', 'site-footer__title'], false)
            ->assertDontSee('Instagram (opens', false)->assertDontSee('TikTok (opens', false)->assertDontSee('YouTube (opens', false);
    }

    public function test_an_unsafe_link_has_no_icon(): void
    {
        app(OptionService::class)->set('social_instagram', 'javascript:alert(1)');

        $this->get('/')->assertOk()->assertDontSee('site-footer__social', false)->assertDontSee('javascript:alert', false);
    }
}
