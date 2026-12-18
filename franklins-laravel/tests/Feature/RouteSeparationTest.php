<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteSeparationTest extends TestCase
{
    public function test_frontend_routes_use_the_web_middleware_group(): void
    {
        $this->assertContains('web', Route::getRoutes()->getByName('home')->gatherMiddleware());
    }

    public function test_admin_area_has_no_routes_until_requirements_are_approved(): void
    {
        $this->get('/admin')->assertNotFound();
    }

    public function test_no_api_routes_are_registered(): void
    {
        $apiRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api'));

        $this->assertCount(0, $apiRoutes);
    }
}
