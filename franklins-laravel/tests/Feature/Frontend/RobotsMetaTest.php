<?php

namespace Tests\Feature\Frontend;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "noindex, nofollow" belongs on the cart, checkout, order confirmation, account and forgot password pages only. */
class RobotsMetaTest extends TestCase
{
    use RefreshDatabase;

    private const TAG = '<meta name="robots" content="noindex, nofollow">';

    private function assertTagOnce(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, self::TAG), $url);
        $this->assertSame(1, substr_count($html, 'name="robots"'), $url);
    }

    public function test_private_pages_carry_the_tag_once(): void
    {
        $this->assertTagOnce(route('cart'));
        $this->assertTagOnce(route('password.request'));

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]));
        $this->assertTagOnce(route('account'));
    }

    public function test_other_pages_do_not_carry_it(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/', '/shop', '/shop/beer', '/shop/wine?subtype=Red', '/on-sale', '/deals', '/new-arrivals', '/brands/heineken', '/search?q=beer',
            '/product/test-ipa-1-sample-ipa-01', '/weddings-and-parties', '/login', '/register', '/reset-password/token'] as $url) {
            $this->get($url)->assertOk()->assertDontSee(self::TAG, false);
        }
    }
}
