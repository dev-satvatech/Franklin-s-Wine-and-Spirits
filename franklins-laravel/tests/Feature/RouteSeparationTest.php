<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_frontend_routes_use_the_web_middleware_group(): void
    {
        $this->assertContains('web', Route::getRoutes()->getByName('home')->gatherMiddleware());
    }

    public function test_the_admin_panel_lives_under_portal_only(): void
    {
        $this->get('/admin')->assertNotFound();

        $admin = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'admin.'));

        $this->assertNotEmpty($admin);
        foreach ($admin as $route) {
            $this->assertTrue($route->uri() === 'portal' || str_starts_with($route->uri(), 'portal/'), $route->uri());
            // Only the sign-in page is open to signed-out visitors.
            if (! in_array($route->getName(), ['admin.login', 'admin.login.store'], true)) {
                $this->assertContains('auth:admin', $route->gatherMiddleware(), $route->uri());
                $this->assertContains('staff', $route->gatherMiddleware(), $route->uri());
            }
        }
    }

    public function test_no_api_routes_are_registered(): void
    {
        $apiRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api'));

        $this->assertCount(0, $apiRoutes);
    }
}
