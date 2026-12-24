<?php

namespace App\Services\Products;

use App\Models\Department;
use App\Models\Media;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Media\SiteImages;
use App\Support\MediaUrl;
use InvalidArgumentException;

/**
 * Picks the image to show for a product, in this order:
 *  1. the image of the size that is shown (a cart line, an order), when a size is given;
 *  2. the product's main image, then the one of its first size that has one (uploads first, then image paths from before
 *     there were uploads);
 *  3. the placeholder of its department;
 *  4. the default placeholder from the Settings page (SiteImages).
 *
 * For listings, eager load RELATIONS first so this runs no extra queries.
 */
class ProductImageResolver
{
    /** What to eager load on a family when showing a list of images, so each one doesn't add its own queries. */
    public const RELATIONS = ['media', 'department.media', 'items.media', 'items.meta'];

    public function __construct(private readonly SiteImages $site) {}

    public function url(ProductFamily $family, string $size = 'card', ?ProductItem $item = null): string
    {
        if (! array_key_exists($size, ProductFamily::IMAGE_SIZES)) {
            throw new InvalidArgumentException("Unknown image size [{$size}]. Use one of: ".implode(', ', array_keys(ProductFamily::IMAGE_SIZES)));
        }

        return $this->own($family, $size, $item) ?? $this->placeholder($family->department, $size);
    }

    /** The copies of an uploaded image with their widths, for srcset; null when there is nothing to choose from. */
    public function srcset(ProductFamily $family, ?ProductItem $item = null): ?string
    {
        $image = $this->find($family, $item);

        return $image instanceof Media ? self::srcsetOf($image) : null;
    }

    /** @param  list<string>|null  $sizes  the copies to choose from; without them, those of a product image */
    public static function srcsetOf(Media $media, ?array $sizes = null): ?string
    {
        [$width, $height] = [(int) $media->getCustomProperty('width'), (int) $media->getCustomProperty('height')];
        $candidates = [];
        foreach ($sizes ?? array_keys(ProductFamily::IMAGE_SIZES) as $size) {
            $recipe = $media->versions()[$size] ?? null;
            if ($recipe !== null && $width > 0 && $height > 0 && $media->hasGeneratedConversion($size)) {
                // A copy is as wide as its box allows, so a tall bottle is narrower than the box.
                $real = (int) round($width * min(1, $recipe['w'] / $width, $recipe['h'] / $height));
                $candidates[$real] ??= MediaUrl::of($media, $size).' '.$real.'w';
            }
        }

        return count($candidates) > 1 ? implode(', ', $candidates) : null;
    }

    /** The product's own image, or null when it has none and shows a placeholder. */
    public function own(ProductFamily $family, string $size = 'card', ?ProductItem $item = null): ?string
    {
        $image = $this->find($family, $item);

        return match (true) {
            $image instanceof Media => MediaUrl::of($image, $size),
            $image !== null => asset($image),
            default => null,
        };
    }

    public function placeholder(?Department $department, string $size = 'card'): string
    {
        return $department?->imageUrlFor('placeholder', $size) ?? $this->site->placeholder($size);
    }

    /**
     * The image for an email, as a full address, or null when there is none mail apps can show: the drawings that came
     * with the website are SVG. A PNG where there is one, because Outlook doesn't show WebP.
     */
    public function emailUrl(ProductFamily $family, ?ProductItem $item = null): ?string
    {
        $image = $this->find($family, $item);
        if ($image instanceof Media) {
            return MediaUrl::of($image, [ProductFamily::EMAIL_IMAGE, 'thumb']);
        }
        if ($image !== null) {
            $png = preg_replace('/\.webp$/', '.png', $image);

            return asset(is_file(public_path($png)) ? $png : $image);
        }

        return MediaUrl::of($family->department?->getFirstMedia('placeholder'), ProductFamily::EMAIL_IMAGE) ?? $this->site->emailPlaceholder();
    }

    /** Alt text: the image's own alt text, or the product name. */
    public function alt(ProductFamily $family, ?ProductItem $item = null): string
    {
        $image = $this->find($family, $item);

        return ($image instanceof Media ? $image->alt() : '') ?: $family->product_family_name;
    }

    /**
     * Every image for the product page: the product's own first, then the ones of its sizes.
     *
     * @param  iterable<ProductItem>  $items  the sizes on the page
     * @return list<array{url: string, srcset: string|null, thumb: string, alt: string, item: int|null}> item: the size it belongs to
     */
    public function gallery(ProductFamily $family, iterable $items): array
    {
        $images = [];
        foreach ([$family, ...$items] as $owner) {
            $media = $owner->getMedia(ProductFamily::IMAGE_COLLECTION);
            $path = $media->isEmpty() ? $owner->builtInImage(ProductFamily::IMAGE_COLLECTION) : null;
            foreach ($path === null ? $media : [$path] as $image) {
                $isMedia = $image instanceof Media;
                $url = $isMedia ? MediaUrl::of($image, 'large') : asset($image);
                // The same picture may be set on several sizes.
                $images[$url.'|'.($owner instanceof ProductItem ? $owner->getKey() : '')] = [
                    'url' => $url,
                    'srcset' => $isMedia ? self::srcsetOf($image) : null,
                    'thumb' => $isMedia ? MediaUrl::of($image, 'thumb') : $url,
                    'alt' => ($isMedia ? $image->alt() : '') ?: $family->product_family_name,
                    'item' => $owner instanceof ProductItem ? (int) $owner->getKey() : null,
                ];
            }
        }

        return array_values($images);
    }

    /** An upload, or the path of a file in public/. */
    private function find(ProductFamily $family, ?ProductItem $item): Media|string|null
    {
        $collection = ProductFamily::IMAGE_COLLECTION;
        if ($item !== null && $family->relationLoaded('items')) {
            // The same size, with its images already loaded.
            $item = $family->items->find($item->getKey()) ?? $item;
        }
        if ($item !== null && ($image = $item->mainImage() ?? $item->builtInImage($collection))) {
            return $image;
        }
        if ($image = $family->mainImage()) {
            return $image;
        }
        foreach ($this->items($family) as $size) {
            if ($image = $size->mainImage()) {
                return $image;
            }
        }
        if ($image = $family->builtInImage($collection)) {
            return $image;
        }
        foreach ($this->items($family) as $size) {
            if ($image = $size->builtInImage($collection)) {
                return $image;
            }
        }

        return null;
    }

    /** @return iterable<ProductItem> */
    private function items(ProductFamily $family): iterable
    {
        return $family->relationLoaded('items')
            ? $family->items->sortBy('product_item_sort_order')
            : $family->items()->orderBy('product_item_sort_order')->get();
    }
}
