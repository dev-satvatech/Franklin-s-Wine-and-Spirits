<?php

namespace Tests\Feature\Frontend;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_home_page_loads_the_site_assets(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset('assets/css/styles.css'), false)
            ->assertSee(asset('assets/js/boot.js'), false)
            ->assertSee(asset('assets/fonts/inter-latin-var.woff2'), false);
    }

    public function test_copied_static_assets_exist(): void
    {
        foreach ([
            'assets/css/styles.css',
            'assets/js/boot.js',
            'assets/fonts/inter-latin-var.woff2',
            'assets/img/logo.webp',
            'assets/img/favicon-32.png',
        ] as $path) {
            $this->assertFileExists(public_path($path));
        }
    }

    public function test_no_node_or_vite_tooling_is_present(): void
    {
        foreach (['package.json', 'vite.config.js', 'public/build'] as $path) {
            $this->assertFileDoesNotExist(base_path($path));
        }
    }
}
