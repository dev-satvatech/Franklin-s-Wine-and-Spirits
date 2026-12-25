<?php

namespace Tests\Feature\Backend;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Media;
use App\Models\Option;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\SiteNotification;
use App\Models\User;
use App\Services\Media\MediaManager;
use App\Services\Media\MediaSettings;
use App\Services\Media\SiteImages;
use App\Services\Products\ProductImageResolver;
use App\Services\Settings\OptionService;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private Department $wine;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->wine = Department::factory()->create(['department_slug' => 'wine', 'department_name' => 'Wine']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function image(int $width = 1200, int $height = 1600, string $name = 'My Photo (1).jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, $width, $height);
    }

    private function upload(string $owner, int $id, string $slot, UploadedFile ...$files): void
    {
        $this->postJson("/portal/images/{$owner}/{$id}/{$slot}", ['images' => $files])->assertOk()->assertJsonStructure(['message', 'html']);
    }

    /** @return list<string> */
    private function files(): array
    {
        return Storage::disk('public')->allFiles();
    }

    private function option(string $key, mixed $value): void
    {
        app(OptionService::class)->set($key, $value);
        request()->attributes->remove('store_options');
    }

    public function test_every_kind_of_image_has_its_own_folder(): void
    {
        $media = app(MediaManager::class);
        $family = ProductFamily::factory()->create();
        foreach ([
            'department' => [$this->wine, 'thumbnail'], 'product' => [$this->wine, 'placeholder'],
            'category' => [Category::factory()->create(), 'banner'], 'tag' => [ProductTag::factory()->create(), 'icon'],
            'brand' => [Brand::factory()->create(), 'logo'], 'coupon' => [Coupon::factory()->create(), 'image'],
            'product_family' => [$family, 'images'], 'product_size' => [ProductItem::factory()->create(['product_family_id' => $family->getKey()]), 'images'],
            'website_notification' => [SiteNotification::factory()->create(), 'image'], 'logo' => [SiteImages::owner(), Option::LOGO],
        ] as $folder => [$owner, $slot]) {
            $row = $media->add($owner, $slot, $this->image());
            $this->assertMatchesRegularExpression("#^media/{$folder}/[a-z0-9]{12}/My-Photo-1\.jpg$#", $row->getPathRelativeToRoot());
            $this->assertNotEmpty(array_filter($row->generated_conversions), $folder);
            foreach (array_keys(array_filter($row->generated_conversions)) as $version) {
                Storage::disk('public')->assertExists($row->getPathRelativeToRoot($version));
            }
        }
    }

    public function test_an_upload_keeps_the_original_and_makes_webp_copies_that_keep_its_shape(): void
    {
        $file = $this->image(1200, 1600);
        $original = file_get_contents($file->getRealPath());
        $family = ProductFamily::factory()->create();
        $this->upload('product_family', $family->getKey(), 'images', $file);

        $media = $family->fresh()->mainImage();
        $disk = Storage::disk('public');
        $this->assertSame($original, $disk->get($media->getPathRelativeToRoot()));
        $this->assertSame([1200, 1600], [$media->getCustomProperty('width'), $media->getCustomProperty('height')]);
        foreach (['thumb' => [150, 200], 'card' => [300, 400], 'large' => [600, 800]] as $version => $size) {
            $info = getimagesize($disk->path($media->getPathRelativeToRoot($version)));
            $this->assertSame([...$size, 'image/webp'], [$info[0], $info[1], $info['mime']], $version);
        }
        $this->assertSame('storage/'.$media->getPathRelativeToRoot(), $family->fresh()->product_family_og_image);
    }

    public function test_a_small_image_is_never_enlarged(): void
    {
        $this->upload('department', $this->wine->getKey(), 'thumbnail', $this->image(120, 120));
        $media = $this->wine->fresh()->getFirstMedia('thumbnail');

        $this->assertSame(120, getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot('card')))[0]);
    }

    public function test_the_same_image_is_stored_once_and_only_deleted_with_its_last_use(): void
    {
        [$first, $second] = ProductFamily::factory()->count(2)->create()->all();
        $bytes = $this->image()->getContent();
        $file = fn () => UploadedFile::fake()->createWithContent('bottle.jpg', $bytes);

        $this->upload('product_family', $first->getKey(), 'images', $file());
        $files = $this->files();
        $this->upload('product_family', $second->getKey(), 'images', $file());

        $this->assertSame($files, $this->files());
        $this->assertDatabaseCount('media', 2);
        $this->assertNotSame($first->mainImage()->uuid, $second->mainImage()->uuid);

        $this->deleteJson("/portal/images/product_family/{$first->getKey()}/images/{$first->mainImage()->id}")->assertOk();
        $this->assertSame($files, $this->files());
        $this->assertNull($first->fresh()->product_family_og_image);

        $second->delete();
        $this->assertSame([], $this->files());
        $this->assertDatabaseEmpty('media');
    }

    public function test_replacing_an_image_with_itself_keeps_its_files(): void
    {
        $bytes = $this->image()->getContent();
        $file = fn () => UploadedFile::fake()->createWithContent('bottle.jpg', $bytes);
        $this->upload('department', $this->wine->getKey(), 'banner', $file());
        $files = $this->files();
        $this->upload('department', $this->wine->getKey(), 'banner', $file());

        $this->assertSame($files, $this->files());
        $this->assertCount(1, $this->wine->fresh()->getMedia('banner'));
    }

    public function test_a_rollback_leaves_no_files_and_deletes_none(): void
    {
        $this->upload('department', $this->wine->getKey(), 'thumbnail', $this->image());
        $files = $this->files();

        try {
            DB::transaction(function () {
                app(MediaManager::class)->add($this->wine->fresh(), 'thumbnail', $this->image(500, 500, 'other.png'));
                throw new \RuntimeException('stop');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame($files, $this->files());
        $this->assertSame('My-Photo-1.jpg', $this->wine->fresh()->getFirstMedia('thumbnail')->file_name);
    }

    public function test_several_images_are_added_ordered_described_replaced_and_deleted(): void
    {
        $family = ProductFamily::factory()->create(['product_family_name' => 'Merlot']);
        $url = "/portal/images/product_family/{$family->getKey()}/images";
        $this->upload('product_family', $family->getKey(), 'images', $this->image(800, 900, 'a.jpg'), $this->image(810, 900, 'b.jpg'), $this->image(820, 900, 'c.jpg'));
        [$a, $b, $c] = $family->fresh()->getMedia('images')->modelKeys();

        $this->putJson("{$url}/order", ['order' => [$c, $a, $b]])->assertOk();
        $this->assertStringEndsWith('/c.jpg', $family->fresh()->product_family_og_image);
        foreach ([[$c, $a], [$c, $a, 999], [$c, $c, $a], []] as $order) {
            $this->putJson("{$url}/order", ['order' => $order])->assertUnprocessable();
        }

        $this->patchJson("{$url}/{$a}", ['alt' => 'Back label'])->assertOk();
        $this->postJson("{$url}/{$a}", ['images' => [$this->image(830, 900, 'd.png')]])->assertOk();
        $images = $family->fresh()->getMedia('images');
        $this->assertSame(['c.jpg', 'd.png', 'b.jpg'], $images->pluck('file_name')->all());
        $this->assertSame('Back label', $images[1]->alt());

        $this->deleteJson("{$url}/{$c}")->assertOk();
        $this->assertStringEndsWith('/d.png', $family->fresh()->product_family_og_image);
        $this->get("/portal/products/{$family->getKey()}")->assertOk()->assertSee('Main image')->assertSee('value="Back label"', false);
    }

    public function test_size_images_belong_to_their_own_size(): void
    {
        $family = ProductFamily::factory()->create();
        [$small, $large] = ProductItem::factory()->count(2)->create(['product_family_id' => $family->getKey()])->all();
        $this->upload('product_item', $small->getKey(), 'images', $this->image(400, 500, 'small.jpg'), $this->image(410, 500, 'small-back.jpg'));
        $media = $small->fresh()->mainImage();

        $this->assertCount(0, $large->fresh()->getMedia('images'));
        // Not through another size or another kind of image.
        $this->deleteJson("/portal/images/product_item/{$large->getKey()}/images/{$media->id}")->assertNotFound();
        $this->deleteJson("/portal/images/department/{$this->wine->getKey()}/banner/{$media->id}")->assertNotFound();
        $this->assertCount(2, $small->fresh()->getMedia('images'));

        $images = app(ProductImageResolver::class);
        $this->assertStringContainsString('small-thumb.webp', $images->url($family->fresh(), 'thumb', $small));
        $this->upload('product_family', $family->getKey(), 'images', $this->image(400, 500, 'family.jpg'));
        $this->assertStringContainsString('family-thumb.webp', $images->url($family->fresh(), 'thumb', $large));
        $this->assertStringContainsString('small-thumb.webp', $images->url($family->fresh(), 'thumb', $small));
    }

    public function test_wrong_files_are_refused(): void
    {
        $url = "/portal/images/department/{$this->wine->getKey()}/banner";
        $moving = UploadedFile::fake()->createWithContent('moving.webp', "RIFF\x1e\0\0\0WEBPVP8X\x0a\0\0\0\x02\0\0\0\x83\x04\0\x83\x04\0");
        foreach ([
            'JPG, PNG or WebP' => UploadedFile::fake()->createWithContent('page.jpg', '<?php echo 1;'),
            'Choose a JPG' => UploadedFile::fake()->image('moving.gif', 1000, 500),
            'at least 800 × 200 px' => $this->image(700, 300),
            'Moving images' => $moving,
            'at most '.app(MediaSettings::class)->maxUploadLabel() => $this->image(1000, 500)->size(5200),
        ] as $message => $file) {
            $response = $this->postJson($url, ['images' => [$file]])->assertUnprocessable();
            $this->assertStringContainsString($message, $response->json('errors')['images.0'][0]);
        }
        $this->postJson($url, [])->assertJsonValidationErrors('images');
        $this->postJson($url, ['images' => [$this->image(), $this->image()]])->assertJsonValidationErrors('images');
        $favicon = '/portal/images/option/'.SiteImages::owner()->getKey().'/favicon';
        $this->postJson($favicon, ['images' => [$this->image(200, 100)]])->assertJsonValidationErrors(['images.0' => 'square']);
        $this->assertSame([], $this->files());
        $this->assertDatabaseEmpty('media');
    }

    public function test_a_damaged_image_gives_a_message_and_leaves_nothing_behind(): void
    {
        $bytes = substr(UploadedFile::fake()->image('x.png', 900, 900)->getContent(), 0, 40);
        $this->postJson("/portal/images/department/{$this->wine->getKey()}/thumbnail", ['images' => [UploadedFile::fake()->createWithContent('x.png', $bytes)]])
            ->assertJsonValidationErrors(['images' => 'can’t be opened']);
        $this->assertDatabaseEmpty('media');
        $this->assertSame([], $this->files());
    }

    public function test_who_may_change_images(): void
    {
        $id = SiteImages::owner()->getKey();
        $other = Option::create(['option_key' => 'store_name', 'option_value' => 'X']);
        $this->postJson("/portal/images/option/{$other->getKey()}/logo", ['images' => [$this->image()]])->assertNotFound();
        $this->postJson('/portal/images/user/1/logo', ['images' => [$this->image()]])->assertNotFound();
        $this->postJson("/portal/images/department/{$this->wine->getKey()}/nothing", ['images' => [$this->image()]])->assertNotFound();

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->upload('department', $this->wine->getKey(), 'thumbnail', $this->image());
        $this->postJson("/portal/images/option/{$id}/logo", ['images' => [$this->image()]])->assertForbidden();
        $this->deleteJson("/portal/images/option/{$id}/logo")->assertForbidden();

        $this->actingAs(User::factory()->create(), 'admin');
        $this->postJson("/portal/images/department/{$this->wine->getKey()}/thumbnail", ['images' => [$this->image()]])->assertRedirect();
        $this->assertCount(1, Media::all());
    }

    public function test_the_media_settings_decide_how_copies_are_made_and_apply_to_existing_images(): void
    {
        $this->seed(OptionSeeder::class);
        $this->get('/portal/settings')->assertOk()->assertSee('Default product placeholder');
        $this->get('/portal/storeback/setting')->assertOk()->assertSee('Media Management')->assertSee('Convert to WebP')->assertSee('media/product_family/');
        $this->upload('department', $this->wine->getKey(), 'thumbnail', $this->image());
        $url = $this->wine->fresh()->imageUrlFor('thumbnail', 'thumb');
        $this->assertStringEndsWith('-thumb.webp', $url);

        $this->option('media_webp', false);
        $this->option('media_width_thumb', 120);
        app()->forgetScopedInstances();
        // The address of an image that is there already doesn't change by itself.
        $this->assertSame($url, $this->wine->fresh()->imageUrlFor('thumbnail', 'thumb'));

        $this->postJson('/portal/settings/media')->assertOk()->assertJson(['updated' => 1, 'left' => 0, 'missing' => 0])->assertJsonStructure(['html']);
        $media = $this->wine->fresh()->getFirstMedia('thumbnail');
        $this->assertStringEndsWith('-thumb.jpg', $this->wine->fresh()->imageUrlFor('thumbnail', 'thumb'));
        $this->assertSame([90, 120], array_slice(getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot('thumb'))), 0, 2));
        $this->assertCount(3, $this->files()); // the original and two copies, no old ones
        $this->postJson('/portal/settings/media')->assertJson(['updated' => 0]);

        $this->option('media_optimize', false);
        $this->option('media_keep_original', false);
        $this->upload('department', $this->wine->getKey(), 'banner', $this->image(3000, 1000, 'wide.jpg'));
        $banner = $this->wine->fresh()->getFirstMedia('banner');
        $this->assertSame([], $banner->generated_conversions);
        $this->assertSame([1920, 640], array_slice(getimagesize(Storage::disk('public')->path($banner->getPathRelativeToRoot())), 0, 2));
    }

    public function test_wrong_media_settings_are_refused(): void
    {
        $this->seed(OptionSeeder::class);
        $id = Option::where('option_key', 'media_quality')->value('option_id');
        foreach ([10, 101, '80.5', ''] as $value) {
            $this->putJson('/portal/settings/options', ['options' => [$id => $value]])->assertJsonValidationErrors("options.{$id}");
        }
        $this->putJson('/portal/settings/options', ['options' => [$id => 70]])->assertOk();
        $this->assertSame(70, Option::find($id)->option_value);
    }

    public function test_images_from_before_the_folders_still_show_and_are_moved(): void
    {
        $family = ProductFamily::factory()->create();
        $media = app(MediaManager::class)->add($family, 'images', $this->image(900, 1200, 'old.jpg'));
        // As the package stored it until now.
        $disk = Storage::disk('public');
        $disk->move($media->getPathRelativeToRoot(), "{$media->id}/old.jpg");
        foreach (['thumb' => 'webp', 'card' => 'webp', 'large' => 'webp', 'email' => 'png'] as $version => $type) {
            $disk->move($media->getPathRelativeToRoot($version), "{$media->id}/conversions/old-{$version}.{$type}");
        }
        DB::table('media')->update(['directory' => null, 'content_hash' => null, 'custom_properties' => '[]']);

        $images = app(ProductImageResolver::class);
        $this->assertStringEndsWith("/storage/{$media->id}/conversions/old-card.webp", $images->url($family->fresh()));

        $this->artisan('media:update')->expectsOutputToContain('1 images updated')->assertSuccessful();
        $this->assertStringContainsString('/storage/media/product_family/', $images->url($family->fresh()));
        $this->assertFalse($disk->exists("{$media->id}/old.jpg"));
        $this->assertCount(5, $this->files());
    }

    public function test_a_missing_file_is_reported_and_does_not_stop_the_others(): void
    {
        $this->upload('department', $this->wine->getKey(), 'thumbnail', $this->image());
        $this->upload('department', $this->wine->getKey(), 'og_image', $this->image(1200, 630));
        Storage::disk('public')->delete($this->wine->fresh()->getFirstMedia('thumbnail')->getPathRelativeToRoot());

        $this->artisan('media:update --force')->expectsOutputToContain('1 images updated')->expectsOutputToContain('1 images have no file')->assertSuccessful();
        $this->assertSame(2, Media::count());
    }

    public function test_the_placeholder_order_is_product_department_default(): void
    {
        $family = ProductFamily::factory()->create(['department_id' => $this->wine->getKey()]);
        $url = function () use ($family) {
            app()->forgetScopedInstances();

            return app(ProductImageResolver::class)->url($family->fresh());
        };
        $this->assertStringEndsWith('placeholders/wine.svg', $url());

        $site = SiteImages::owner();
        $this->upload('option', $site->getKey(), Option::PLACEHOLDER, $this->image(400, 400, 'global.png'));
        $this->assertStringEndsWith('placeholders/wine.svg', $url());

        $this->upload('department', $this->wine->getKey(), 'placeholder', $this->image(410, 400, 'winery.png'));
        $this->assertStringEndsWith('winery-card.webp', $url());

        $this->deleteJson("/portal/images/department/{$this->wine->getKey()}/placeholder/".$this->wine->fresh()->getFirstMedia('placeholder')->id)->assertOk();
        $this->assertStringEndsWith('global-card.webp', $url());

        $this->deleteJson("/portal/images/option/{$site->getKey()}/product_placeholder/".$site->fresh()->getFirstMedia(Option::PLACEHOLDER)->id)->assertOk();
        $this->assertStringEndsWith('placeholders/spirits.svg', $url());

        $this->upload('product_family', $family->getKey(), 'images', $this->image(420, 400, 'own.png'));
        $this->assertStringEndsWith('own-card.webp', $url());
    }

    public function test_an_image_that_came_with_the_website_can_be_removed(): void
    {
        $this->wine->update(['department_thumbnail' => 'assets/img/categories/wine.webp']);
        $this->get("/portal/departments/{$this->wine->getKey()}")->assertOk()->assertSee('Came with the website');
        $this->deleteJson("/portal/images/department/{$this->wine->getKey()}/thumbnail")->assertOk();

        $this->assertNull($this->wine->fresh()->department_thumbnail);
        $this->assertFileExists(public_path('assets/img/categories/wine.webp'));
    }

    public function test_logo_and_favicon_show_everywhere_and_go_back_to_the_built_in_ones(): void
    {
        $this->get('/')->assertSee('assets/img/logo.webp', false)->assertSee('favicon-32.png', false);
        $site = SiteImages::owner();
        $this->upload('option', $site->getKey(), 'logo', $this->image(1200, 300, 'brand.png'));
        $this->upload('option', $site->getKey(), 'favicon', $this->image(256, 256, 'icon.png'));
        app()->forgetScopedInstances();

        $this->get('/')->assertOk()->assertSee('brand-logo.webp" alt="Franklin\'s Wine and Spirits home" width="600" height="150"', false)
            ->assertSee('icon-icon.png', false)->assertSee('icon-touch_icon.png', false)->assertDontSee('assets/img/logo', false);
        $this->get('/portal/settings')->assertOk()->assertSee('brand-logo.webp', false)->assertSee('icon-icon.png', false)->assertDontSee('franklins-logo.png', false);
        $this->assertStringContainsString('brand-email_logo.png', view('components.emails.header', ['store' => ['name' => 'X']])->render());

        $this->deleteJson("/portal/images/option/{$site->getKey()}/logo/".$site->fresh()->getFirstMedia('logo')->id)->assertOk();
        app()->forgetScopedInstances();
        $this->get('/')->assertSee('assets/img/logo.webp', false);
    }

    public function test_the_store_image_is_on_the_store_details_card_and_can_be_replaced_and_deleted(): void
    {
        $this->seed(OptionSeeder::class);
        $site = SiteImages::owner();
        $url = "/portal/images/option/{$site->getKey()}/store_image";
        $page = $this->get('/portal/settings')->assertOk()->assertSeeInOrder(['id="site-images-title"', '>Store details</h2>', 'Upload store image', 'Store description'], false);
        $this->assertSame(1, substr_count($page->getContent(), "id=\"option-{$site->getKey()}-store_image\""));

        $this->postJson($url, ['images' => [$this->image(500, 200)]])->assertJsonValidationErrors(['images.0' => 'at least 600 × 300 px']);
        $this->postJson($url, ['images' => [UploadedFile::fake()->create('store.pdf', 10, 'application/pdf')]])->assertJsonValidationErrors('images.0');
        $this->assertDatabaseEmpty('media');

        $this->upload('option', $site->getKey(), Option::STORE_IMAGE, $this->image(1200, 800, 'front.jpg'));
        $first = $site->fresh()->getFirstMedia(Option::STORE_IMAGE);
        $this->assertStringStartsWith('media/other/', $first->getPathRelativeToRoot());
        $this->get('/portal/settings')->assertSee('front-card.webp', false);

        $this->postJson("{$url}/{$first->id}", ['images' => [$this->image(900, 600, 'new.jpg')]])->assertOk();
        $this->get('/portal/settings')->assertSee('new-card.webp', false)->assertDontSee('front-card.webp', false);

        $this->deleteJson("{$url}/".$site->fresh()->getFirstMedia(Option::STORE_IMAGE)->id)->assertOk();
        $this->assertDatabaseEmpty('media');
        $this->assertSame([], $this->files());
        $this->get('/portal/settings')->assertOk()->assertSee('Upload store image');

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->postJson($url, ['images' => [$this->image()]])->assertForbidden();
    }

    public function test_it_works_without_javascript(): void
    {
        $url = "/portal/departments/{$this->wine->getKey()}";
        $slot = "department-{$this->wine->getKey()}-banner";
        $this->from($url)->post("/portal/images/department/{$this->wine->getKey()}/banner", ['images' => [$this->image(1000, 400)], '_slot' => $slot])->assertRedirect($url)->assertSessionHas('status', 'Banner saved');
        $this->from($url)->post("/portal/images/department/{$this->wine->getKey()}/banner", ['images' => [$this->image(100, 40)], '_slot' => $slot])->assertRedirect($url);
        $this->get($url)->assertSee('The image must be at least 800 × 200 px.');
    }
}
