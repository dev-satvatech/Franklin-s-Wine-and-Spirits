<?php

namespace Tests\Feature\Frontend;

use App\Models\SiteNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The website's /notifications page, and the Admin Panel pages that fill it. */
class SiteNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function asAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        return $changes + ['title' => 'Holiday hours', 'body' => 'We close early on Christmas Eve.', 'url' => '/deals', 'published' => '1'];
    }

    public function test_the_page_shows_published_notifications_newest_first(): void
    {
        $this->get('/notifications')->assertOk()->assertSee('There are no notifications right now');

        SiteNotification::factory()->create(['site_notification_title' => 'Older', 'site_notification_published_at' => now()->subDay()]);
        SiteNotification::factory()->create(['site_notification_title' => 'Newer', 'site_notification_body' => '<script>x</script>', 'site_notification_url' => '/deals']);
        SiteNotification::factory()->hidden()->create(['site_notification_title' => 'Draft']);

        $this->get('/notifications')->assertOk()
            ->assertSee('<title>Notifications | Franklin&#039;s Wine and Spirits</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('notifications').'">', false)
            ->assertSeeInOrder(['Newer', 'Older'])->assertDontSee('Draft')
            ->assertSee('&lt;script&gt;x&lt;/script&gt;', false)
            ->assertSee('href="'.url('/deals').'">Learn more', false)
            ->assertDontSee('data-news-more', false);
        $this->get('/')->assertSee('href="'.route('notifications').'"', false);
    }

    public function test_load_more_brings_every_notification_once(): void
    {
        // The same moment for all, so the order also depends on the id.
        SiteNotification::factory()->count(20)->create();
        $page = $this->get('/notifications')->assertOk()->assertSee('data-news-more', false);
        $this->assertSame(9, substr_count($page->getContent(), 'class="news-card"'));
        $next = $page->viewData('notifications')->nextPageUrl();

        // Published after the page was opened: it must not push a card into the next load twice.
        SiteNotification::factory()->create(['site_notification_published_at' => now()->addMinute()]);
        $second = $this->getJson($next)->assertOk();
        $third = $this->getJson($second->json('next'))->assertOk()->assertJsonPath('next', null);

        $this->assertSame(9, substr_count($second->json('html'), 'class="news-card"'));
        $this->assertSame(2, substr_count($third->json('html'), 'class="news-card"'));
        $all = $page->getContent().$second->json('html').$third->json('html');
        foreach (SiteNotification::orderBy('site_notification_id')->limit(20)->get() as $n) {
            $this->assertSame(1, substr_count($all, '>'.e($n->site_notification_title).'</h2>'));
        }
        // Without JavaScript the link is a page of its own.
        $this->get($next)->assertOk()->assertSee('class="news-card"', false);
    }

    public function test_an_admin_creates_edits_hides_and_deletes_one_with_an_image(): void
    {
        $this->asAdmin();
        $this->get('/portal/site-notifications/create')->assertOk();
        $this->post('/portal/site-notifications', $this->form(['image' => UploadedFile::fake()->image('shop.jpg', 1200, 800)]))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.site-notifications.index'));

        $n = SiteNotification::sole();
        $this->assertStringEndsWith('.webp', $n->imageUrl());
        $this->get('/notifications')->assertSee('Holiday hours')->assertSee($n->imageUrl(), false);

        $url = "/portal/site-notifications/{$n->getKey()}";
        $this->get("{$url}/edit")->assertOk()->assertSee($n->imageUrl(), false);
        $this->put($url, $this->form(['title' => 'New hours', 'url' => '', 'image' => UploadedFile::fake()->image('new.png', 600, 400)]))->assertSessionHasNoErrors();
        $this->assertSame(['New hours', null, 1], [$n->fresh()->site_notification_title, $n->fresh()->site_notification_url, $n->media()->count()]);
        $this->put($url, $this->form(['remove_image' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($n->fresh()->imageUrl());

        $this->postJson("{$url}/hide")->assertOk();
        $this->get('/notifications')->assertDontSee('Holiday hours');
        $this->postJson("{$url}/publish")->assertOk();
        $this->get('/notifications')->assertSee('Holiday hours');
        $this->getJson('/portal/site-notifications')->assertOk()->assertJsonStructure(['list']);
        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseEmpty('site_notifications');
    }

    public function test_the_image_uses_the_address_of_the_visitor_on_both_pages(): void
    {
        $this->asAdmin();
        $this->post('/portal/site-notifications', $this->form(['image' => UploadedFile::fake()->image('Our shop.jpg', 900, 600)]))->assertSessionHasNoErrors();
        $media = SiteNotification::sole()->getFirstMedia(SiteNotification::IMAGE_COLLECTION);
        // APP_URL is something else.
        $expected = "src=\"http://shop.test:8080/storage/{$media->directory}/versions/Our-shop-large.webp\"";

        $this->get('http://shop.test:8080/notifications')->assertOk()->assertSee($expected, false);
        $this->get('http://shop.test:8080/portal/site-notifications')->assertOk()->assertSee($expected, false);
        $this->get('http://shop.test:8080/portal/site-notifications/'.$media->model_id.'/edit')->assertOk()->assertSee($expected, false);
    }

    public function test_images_load_without_the_storage_link_but_private_files_do_not(): void
    {
        Storage::disk('public')->put('1/shop.webp', 'image');
        Storage::fake('local')->put('secret.txt', 'private');

        $this->get('/storage/1/shop.webp')->assertOk()->assertStreamedContent('image');
        $this->get('/storage/secret.txt')->assertNotFound();
        $this->get('/storage/../private/secret.txt')->assertNotFound();
        $this->put('/storage/1/shop.webp?upload=1')->assertForbidden();
    }

    public function test_deleting_removes_the_image_file(): void
    {
        $this->asAdmin();
        $this->post('/portal/site-notifications', $this->form(['image' => UploadedFile::fake()->image('shop.jpg', 900, 600)]));
        $this->assertNotEmpty(Storage::disk('public')->allFiles());

        $this->deleteJson('/portal/site-notifications/'.SiteNotification::sole()->getKey())->assertOk();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{string, bool}> */
    public static function links(): array
    {
        return [
            'page' => ['/shop/wine?sort=new#top', true], 'home' => ['/', true], 'https' => ['https://example.com/a?b=1', true],
            'script' => ['javascript:alert(1)', false], 'other site' => ['//evil.example', false], 'backslash' => ['/\\evil.example', false],
            'no scheme' => ['example.com', false], 'data' => ['data:text/html,x', false], 'space' => ['/a b', false], 'empty host' => ['https:///x', false],
        ];
    }

    #[DataProvider('links')]
    public function test_a_link_is_a_page_of_this_site_or_a_web_address(string $url, bool $allowed): void
    {
        $this->asAdmin();
        $response = $this->post('/portal/site-notifications', $this->form(['url' => $url]));

        $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('url');
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->asAdmin();
        $this->post('/portal/site-notifications', $this->form(['title' => '', 'body' => str_repeat('a', 601), 'image' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')]))
            ->assertSessionHasErrors(['title', 'body', 'image']);
        $this->assertDatabaseEmpty('site_notifications');
    }

    public function test_images_do_not_cost_a_query_each(): void
    {
        SiteNotification::factory()->count(9)->create();
        DB::enableQueryLog();
        $this->getJson('/notifications')->assertOk();

        $this->assertCount(1, array_filter(DB::getQueryLog(), fn ($q) => preg_match('/from .media./', $q['query']) === 1));
    }
}
