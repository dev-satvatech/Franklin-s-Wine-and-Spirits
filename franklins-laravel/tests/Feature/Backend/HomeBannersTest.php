<?php

namespace Tests\Feature\Backend;

use App\Models\HomeBanner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pages & Banners in the Admin Panel, and the home page's slider it fills. */
class HomeBannersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        return $changes + ['alt' => 'Holiday sale', 'url' => '/deals', 'active' => '1', 'use_original' => '0'];
    }

    private function wide(int $width = 1920, int $height = 600, string $name = 'Holiday Sale.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, $width, $height);
    }

    /** Without the two banners the migration adds. */
    private function withoutDefaults(): void
    {
        HomeBanner::query()->delete();
    }

    public function test_only_admins_can_manage_banners(): void
    {
        $id = HomeBanner::query()->value('home_banner_id');
        $this->get('/portal/dashboard')->assertSee('Storefront')->assertSee('/portal/pages"', false);

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/dashboard')->assertDontSee('Pages &amp; Banners', false);
        $this->get('/portal/pages')->assertForbidden();
        $this->get('/portal/pages/banners/create')->assertForbidden();
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide()]))->assertForbidden();
        $this->putJson('/portal/pages/banners/order', ['order' => [$id]])->assertForbidden();
        $this->postJson("/portal/pages/banners/{$id}/disable")->assertForbidden();
        $this->deleteJson("/portal/pages/banners/{$id}")->assertForbidden();
        $this->assertDatabaseCount('home_banners', 2);

        auth('admin')->logout();
        $this->get('/portal/pages')->assertRedirect(route('admin.login'));
    }

    public function test_the_page_has_two_tabs_and_the_image_guide(): void
    {
        $this->get('/portal/pages')->assertOk()
            ->assertSee('1920 × 600 px')->assertSee('Maximum file size')->assertSee('1 MB')->assertSee('Below 150 KB')
            ->assertSee('data-banner-list', false);
        $this->get('/portal/pages?tab=pages')->assertOk()->assertSee('Nothing here yet')->assertDontSee('data-banner-list', false);
    }

    public function test_the_home_page_keeps_its_two_slides_after_migrating(): void
    {
        $this->get('/')->assertOk()->assertSeeInOrder([
            'aria-label="1 of 2"', 'href="'.url('/shop').'"', 'banner-1-mobile.webp', 'banner-1-desktop.webp', 'fetchpriority="high"',
            'aria-label="2 of 2"', 'href="'.url('/shop?delivery=1').'"', 'banner-2-mobile.webp', 'banner-2-desktop.webp', 'loading="lazy"',
            'Show banner 1', 'Show banner 2',
        ], false);
    }

    public function test_a_new_banner_shows_last_as_optimized_webp(): void
    {
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(2400, 750)]))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.pages.index'));

        $banner = HomeBanner::query()->inOrder()->get()->last();
        $this->assertSame([3, false], [$banner->home_banner_sort_order, $banner->home_banner_use_original]);
        $media = $banner->getFirstMedia(HomeBanner::IMAGE);
        $copy = Storage::disk('public')->path($media->getPathRelativeToRoot('optimized'));
        $this->assertSame([1920, 600, 'image/webp'], [getimagesize($copy)[0], getimagesize($copy)[1], getimagesize($copy)['mime']]);
        $this->assertSame(filesize($copy), $banner->imageBytes());

        // APP_URL is something else.
        $src = "http://shop.test:8080/storage/{$media->id}/conversions/Holiday-Sale-optimized.webp";
        $this->get('http://shop.test:8080/')->assertOk()->assertSeeInOrder(['aria-label="3 of 3"', 'href="http://shop.test:8080/deals"', "src=\"{$src}\"", 'alt="Holiday sale"'], false);
        $this->get('http://shop.test:8080/portal/pages')->assertOk()->assertSee("src=\"{$src}\"", false);
    }

    public function test_the_original_can_be_loaded_instead_and_switched_back_without_a_new_upload(): void
    {
        $this->withoutDefaults();
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(), 'use_original' => '1']))->assertSessionHasNoErrors();
        $banner = HomeBanner::sole();
        $this->get('/')->assertSee('/Holiday-Sale.jpg"', false)->assertDontSee('Holiday-Sale-optimized.webp', false);

        $this->put("/portal/pages/banners/{$banner->getKey()}", $this->form())->assertSessionHasNoErrors();
        $this->get('/')->assertSee('/Holiday-Sale-optimized.webp"', false)->assertDontSee('/Holiday-Sale.jpg"', false);
    }

    public function test_a_banner_without_a_link_is_not_clickable_and_text_is_escaped(): void
    {
        $this->withoutDefaults();
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(), 'url' => '', 'alt' => '"><script>x</script>']))->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->assertDontSee('<script>x', false)->getContent();
        $this->assertMatchesRegularExpression('#<div class="hero__link"#', $html);
        $this->assertDoesNotMatchRegularExpression('#<a class="hero__link#', $html);
    }

    public function test_the_phone_image_is_optional_and_can_be_removed(): void
    {
        $this->withoutDefaults();
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(), 'phone_image' => $this->wide(800, 960, 'phone.png')]))->assertSessionHasNoErrors();
        $banner = HomeBanner::sole();
        $this->get('/')->assertSee('phone-optimized.webp" width="800"', false)->assertSee('hero__link--phone"', false);

        $this->put("/portal/pages/banners/{$banner->getKey()}", $this->form(['remove_phone_image' => '1']))->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('phone-optimized', false)->assertDontSee('hero__link--phone"', false)->assertSee('Holiday-Sale-optimized.webp', false);
    }

    public function test_an_upload_replaces_an_image_that_came_with_the_website(): void
    {
        $banner = HomeBanner::query()->inOrder()->first();
        $this->put("/portal/pages/banners/{$banner->getKey()}", $this->form(['image' => $this->wide(), 'remove_phone_image' => '1']))->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertNull($banner->home_banner_default_image);
        $this->assertNull($banner->imageUrl(HomeBanner::PHONE_IMAGE));
        $this->assertStringContainsString('Holiday-Sale-optimized.webp', $banner->imageUrl());
    }

    public function test_the_order_is_saved_and_followed_by_the_home_page(): void
    {
        $new = HomeBanner::factory()->create(['home_banner_alt' => 'Third', 'home_banner_sort_order' => 3]);
        [$first, $second] = HomeBanner::query()->inOrder()->pluck('home_banner_id')->all();

        $this->putJson('/portal/pages/banners/order', ['order' => [$new->getKey(), $second, $first]])->assertOk()->assertJsonStructure(['message']);

        $this->get('/')->assertSeeInOrder(['alt="Third"', 'alt="Local delivery', 'alt="Pickup or delivery'], false);
    }

    public function test_an_order_from_an_old_page_is_refused(): void
    {
        $ids = HomeBanner::query()->inOrder()->pluck('home_banner_id')->all();
        foreach ([[$ids[1]], [$ids[1], $ids[1]], [$ids[1], 999], [...$ids, 999], ['x', $ids[0]], []] as $order) {
            $this->putJson('/portal/pages/banners/order', ['order' => $order])->assertUnprocessable();
        }
        $this->assertSame($ids, HomeBanner::query()->inOrder()->pluck('home_banner_id')->all());
    }

    public function test_only_enabled_banners_show_and_none_leaves_no_slider(): void
    {
        [$first, $second] = HomeBanner::query()->inOrder()->pluck('home_banner_id')->all();
        $this->postJson("/portal/pages/banners/{$first}/disable")->assertOk();
        $this->get('/')->assertSee('aria-label="1 of 1"', false)->assertDontSee('assets/img/banners/banner-1-mobile.webp', false);

        $this->postJson("/portal/pages/banners/{$second}/disable")->assertOk();
        $this->get('/')->assertOk()->assertDontSee('data-carousel', false)->assertDontSee('rel="preload" href=""', false)->assertSee('<h1 class="visually-hidden">', false);
        $this->getJson('/portal/pages')->assertOk()->assertJsonStructure(['list'])->assertSee('All banners are switched off');

        $this->postJson("/portal/pages/banners/{$first}/enable")->assertOk();
        $this->get('/')->assertSee('banner-1-mobile.webp', false);
    }

    public function test_deleting_removes_the_uploaded_files_but_not_the_ones_of_the_website(): void
    {
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(), 'phone_image' => $this->wide(800, 960)]));
        $this->assertCount(4, Storage::disk('public')->allFiles());

        foreach (HomeBanner::pluck('home_banner_id') as $id) {
            $this->deleteJson("/portal/pages/banners/{$id}")->assertOk();
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseEmpty('home_banners');
        $this->assertDatabaseEmpty('media');
        $this->assertFileExists(public_path('assets/img/banners/banner-1-desktop.webp'));
        $this->get('/portal/pages')->assertOk()->assertSee('No banners yet');
        $this->get('/')->assertOk();
    }

    public function test_replacing_an_image_removes_the_old_files(): void
    {
        $this->withoutDefaults();
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide()]));
        $this->put('/portal/pages/banners/'.HomeBanner::sole()->getKey(), $this->form(['image' => $this->wide(name: 'new.png')]))->assertSessionHasNoErrors();

        $files = Storage::disk('public')->allFiles();
        $this->assertCount(2, $files);
        $this->assertStringNotContainsString('Holiday', implode($files));
    }

    /** @return array<string, array{int, int, bool}> */
    public static function sizes(): array
    {
        return [
            'recommended' => [1920, 600, true], 'smallest' => [1200, 375, true], 'a few pixels off' => [1920, 620, true],
            'too small' => [960, 300, false], 'too large' => [4000, 1250, false], 'too high' => [1920, 1080, false], 'too low' => [1920, 400, false],
        ];
    }

    #[DataProvider('sizes')]
    public function test_the_dimensions_are_checked(int $width, int $height, bool $allowed): void
    {
        $response = $this->post('/portal/pages/banners', $this->form(['image' => $this->wide($width, $height)]));

        $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('image');
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->post('/portal/pages/banners', $this->form(['alt' => '', 'url' => 'javascript:alert(1)', 'active' => 'x', 'use_original' => 'x']))
            ->assertSessionHasErrors(['alt', 'url', 'active', 'use_original', 'image']);
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide()->size(1025)]))->assertSessionHasErrors(['image' => 'The image can be at most 1 MB.']);
        $this->post('/portal/pages/banners', $this->form(['image' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')]))->assertSessionHasErrors('image');
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(name: 'x.gif')]))->assertSessionHasErrors('image');
        $this->post('/portal/pages/banners', $this->form(['image' => $this->wide(), 'phone_image' => $this->wide()]))->assertSessionHasErrors('phone_image');
        $this->assertDatabaseCount('home_banners', 2);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_images_do_not_cost_a_query_each(): void
    {
        HomeBanner::factory()->count(6)->create();
        DB::enableQueryLog();
        $this->get('/')->assertOk();

        $this->assertCount(1, array_filter(DB::getQueryLog(), fn ($q) => preg_match('/from .media. where .*home_banner/', $q['query'].json_encode($q['bindings'])) === 1));
    }
}
