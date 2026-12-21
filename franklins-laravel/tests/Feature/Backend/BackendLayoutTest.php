<?php

namespace Tests\Feature\Backend;

use Tests\TestCase;

class BackendLayoutTest extends TestCase
{
    public function test_backend_layout_renders_on_its_own(): void
    {
        $html = view('backend.layouts.app')->render();

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertStringContainsString('<main id="main">', $html);
        $this->assertStringContainsString('<title>Admin | '.e(config('app.name')).'</title>', $html);
        // It must not pull in the customer site's stylesheet or scripts.
        $this->assertStringNotContainsString('assets/css/styles.css', $html);
        $this->assertStringNotContainsString('assets/js/main.js', $html);
    }

    public function test_backend_still_has_no_routes(): void
    {
        $this->get('/admin')->assertNotFound();
    }
}
