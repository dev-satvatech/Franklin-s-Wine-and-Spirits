<?php

namespace Tests\Feature\Products;

use App\Models\Department;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Products\ProductImageResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function resolver(): ProductImageResolver
    {
        return app(ProductImageResolver::class);
    }

    private function addImage(ProductFamily|ProductItem $model, string $name = 'bottle.jpg', ?string $alt = null): Media
    {
        return $model->addMedia(UploadedFile::fake()->image($name, 1200, 1600))
            ->withCustomProperties(array_filter(['alt' => $alt]))
            ->toMediaCollection(ProductFamily::IMAGE_COLLECTION);
    }

    public function test_an_image_gets_three_webp_sizes(): void
    {
        $family = ProductFamily::factory()->create();

        $media = $this->addImage($family, alt: 'Front of the bottle');

        $this->assertSame('product_family', $media->model_type);
        foreach (ProductFamily::IMAGE_SIZES as $size => $width) {
            $this->assertTrue($media->hasGeneratedConversion($size), $size);
            $path = $media->getPathRelativeToRoot($size);
            Storage::disk('public')->assertExists($path);
            $this->assertStringEndsWith('.webp', $path);
            [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
            $this->assertLessThanOrEqual($width, max($w, $h), $size);
        }
    }

    public function test_only_jpeg_png_and_webp_are_accepted(): void
    {
        $family = ProductFamily::factory()->create();

        $this->expectException(FileUnacceptableForCollection::class);
        $family->addMedia(UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))->toMediaCollection(ProductFamily::IMAGE_COLLECTION);
    }

    public function test_the_first_image_in_order_is_the_main_image(): void
    {
        $family = ProductFamily::factory()->create();
        $first = $this->addImage($family, 'front.jpg');
        $second = $this->addImage($family, 'back.jpg');

        $this->assertTrue($family->fresh()->mainImage()->is($first));

        Media::setNewOrder([$second->id, $first->id]);
        $this->assertTrue($family->fresh()->mainImage()->is($second));
    }

    public function test_resolver_prefers_the_family_image_and_uses_its_alt_text(): void
    {
        $family = ProductFamily::factory()->create(['product_family_name' => 'Sample Bourbon']);
        $item = ProductItem::factory()->create(['product_family_id' => $family->product_family_id]);
        $this->addImage($item, 'item.jpg');
        $this->addImage($family, 'family.jpg', 'Sample Bourbon bottle');

        $family->refresh();
        $this->assertStringEndsWith('family-card.webp', $this->resolver()->url($family));
        $this->assertStringEndsWith('family-large.webp', $this->resolver()->url($family, 'large'));
        $this->assertSame('Sample Bourbon bottle', $this->resolver()->alt($family));
    }

    public function test_resolver_falls_back_to_item_image_then_meta_then_placeholder(): void
    {
        $wine = Department::factory()->create(['department_slug' => 'wine']);
        $family = ProductFamily::factory()->create(['department_id' => $wine->department_id, 'category_id' => null, 'product_family_name' => 'Sample Red']);
        $item = ProductItem::factory()->create(['product_family_id' => $family->product_family_id]);

        $this->assertSame(asset('assets/img/placeholders/wine.svg'), $this->resolver()->url($family->fresh()));
        $this->assertSame('Sample Red', $this->resolver()->alt($family->fresh()));

        $item->addMeta('image', 'assets/img/products/red-wine-400.webp');
        $this->assertSame(asset('assets/img/products/red-wine-400.webp'), $this->resolver()->url($family->fresh()));

        $item->setMeta('image', 'assets/img/products/does-not-exist.webp');
        $this->assertSame(asset('assets/img/placeholders/wine.svg'), $this->resolver()->url($family->fresh()));

        $this->addImage($item, 'item.jpg');
        $this->assertStringEndsWith('item-card.webp', $this->resolver()->url($family->fresh()));
    }

    public function test_listing_images_need_no_extra_queries_when_eager_loaded(): void
    {
        foreach (range(1, 5) as $i) {
            $family = ProductFamily::factory()->create();
            $item = ProductItem::factory()->create(['product_family_id' => $family->product_family_id]);
            $item->addMeta('image', 'assets/img/products/vodka-400.webp');
        }
        $this->addImage(ProductFamily::first());

        $families = ProductFamily::with(['media', 'items.media', 'items.meta', 'department'])->get();

        DB::enableQueryLog();
        foreach ($families as $family) {
            $this->resolver()->url($family);
            $this->resolver()->alt($family);
        }
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_unknown_sizes_are_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->resolver()->url(ProductFamily::factory()->create(), 'huge');
    }
}
