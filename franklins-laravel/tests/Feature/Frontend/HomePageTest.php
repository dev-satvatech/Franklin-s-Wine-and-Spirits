<?php

namespace Tests\Feature\Frontend;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_route_is_named_and_points_to_the_site_root(): void
    {
        $this->assertSame(url('/'), route('home'));
    }

    public function test_home_page_renders_the_frontend_view(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee(config('app.name'));
    }
}
