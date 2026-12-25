<?php

namespace Tests\Feature\Database;

use App\Models\StoreEvent;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SampleEventSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampleEventSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_adds_ten_events_once_and_keeps_changes(): void
    {
        $this->seed(SampleEventSeeder::class);
        $this->assertSame(10, StoreEvent::query()->count());
        $this->assertSame(8, StoreEvent::query()->public()->upcoming()->count());

        StoreEvent::query()->where('store_event_slug', 'test-wine-friday')->update(['store_event_title' => 'Changed']);
        StoreEvent::query()->where('store_event_slug', 'test-open-house')->delete();
        $this->seed(SampleEventSeeder::class);
        $this->assertSame(10, StoreEvent::query()->count());
        $this->assertSame(1, StoreEvent::query()->where('store_event_title', 'Changed')->count());

        $this->get('/events')->assertOk()->assertSee('Test Bourbon Tasting')->assertDontSee('Test Draft Class')->assertDontSee('Test Past Tasting');
        $this->get('/events/test-bourbon-tasting')->assertOk()->assertSee('data-book-form');
    }

    public function test_only_runs_by_name_and_not_in_production(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, StoreEvent::query()->count());

        $this->app['env'] = 'production';
        config(['seeding.dummy_data' => false]);
        (new SampleEventSeeder)->run();
        $this->assertSame(0, StoreEvent::query()->count());
    }
}
