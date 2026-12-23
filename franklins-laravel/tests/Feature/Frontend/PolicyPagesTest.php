<?php

namespace Tests\Feature\Frontend;

use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The policy and legal pages listed in config/policies.php. */
class PolicyPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '/content-claim' => 'Digital Millennium Copyright Act Designated Agent',
        '/accessibility' => 'Accessibility',
        '/terms-and-conditions' => 'Terms and Conditions',
        '/privacy-policy' => 'Privacy Policy',
        '/return-and-refund-policy' => 'Return and Refund Policy',
        '/fulfillment-policy' => 'Fulfillment Policy',
        '/delivery-shipping-claims' => 'Delivery & Shipping Claims',
    ];

    public function test_every_page_has_its_title_text_and_seo_tags(): void
    {
        $descriptions = [];

        foreach (self::PAGES as $url => $title) {
            $html = $this->get($url)->assertOk()->assertViewIs('frontend.pages.policy')
                ->assertSee('<title>'.e($title." | Franklin's Wine and Spirits").'</title>', false)
                ->assertSee('<h1 class="page-title">'.e($title).'</h1>', false)
                ->assertSee('<link rel="canonical" href="'.url($url).'">', false)
                ->assertSee('class="site-header', false)
                ->assertSee('<footer class="site-footer">', false)
                ->assertDontSee('name="robots"', false)
                ->getContent();

            $this->assertSame(1, substr_count($html, '<h1'), $url);
            $this->assertSame(1, preg_match('/<meta name="description" content="([^"]+)">/', $html, $description), $url);
            $descriptions[] = $description[1];

            $this->assertSame(1, preg_match('#<article class="(?:policy|claim-page)">(.+)</article>#s', $html, $text), $url);
            $this->assertGreaterThan(100, strlen(trim(strip_tags($text[1]))), $url);
        }

        $this->assertCount(count(self::PAGES), array_unique($descriptions));
    }

    public function test_the_footer_links_to_every_page(): void
    {
        $response = $this->get(route('cart'))->assertOk();

        foreach (array_keys(self::PAGES) as $url) {
            $response->assertSee('<a href="'.url($url).'">', false);
        }
    }

    public function test_unknown_addresses_are_still_not_found(): void
    {
        $this->get('/not-a-policy')->assertNotFound();
    }

    public function test_the_fulfillment_policy_follows_the_store_settings(): void
    {
        app(OptionService::class)->set('delivery_fee', 7);
        $this->travelTo('2027-03-03 18:00:00'); // a Wednesday

        $this->get('/fulfillment-policy')->assertSee('Pickup is available between 09:00 AM - 09:00 PM.')
            ->assertSee('Delivery fee: $7, free over $100');

        $this->travelTo('2027-03-07 18:00:00'); // a Sunday
        $this->get('/fulfillment-policy')->assertSee('Pickup is available between 10:00 AM - 07:00 PM.');
    }
}
