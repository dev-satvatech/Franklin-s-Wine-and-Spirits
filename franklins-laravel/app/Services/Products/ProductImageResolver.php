<?php

namespace App\Services\Products;

use App\Models\ProductFamily;
use App\Models\ProductItem;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Picks the image to show for a product, in this order:
 *  1. the family's main approved image (Media Library);
 *  2. the main approved image of its first item that has one;
 *  3. an "image" path stored in item meta (how the seeded test products carry their image);
 *  4. the department's placeholder drawing, then a general one.
 *
 * For listings, eager load first so this runs no extra queries:
 * ProductFamily::with(['media', 'items.media', 'items.meta', 'department']).
 */
class ProductImageResolver
{
    public const FALLBACK = 'assets/img/placeholders/spirits.svg';

    /** What to eager load on a family when showing a list of images, so each one doesn't add its own queries. */
    public const RELATIONS = ['media', 'department', 'items.media', 'items.meta'];

    public function url(ProductFamily $family, string $size = 'card'): string
    {
        if (! array_key_exists($size, ProductFamily::IMAGE_SIZES)) {
            throw new InvalidArgumentException("Unknown image size [{$size}]. Use one of: ".implode(', ', array_keys(ProductFamily::IMAGE_SIZES)));
        }

        if ($media = $this->approvedImage($family)) {
            return $media->getAvailableUrl([$size]);
        }

        return asset($this->metaImage($family) ?? $this->placeholder($family));
    }

    /**
     * The image for an email, as a full address, or null when the product has none of its own: the placeholders are
     * SVG drawings, which mail apps don't show. A PNG where there is one, because Outlook doesn't show WebP.
     */
    public function emailUrl(ProductFamily $family): ?string
    {
        if ($media = $this->approvedImage($family)) {
            return url($media->getAvailableUrl([ProductFamily::EMAIL_IMAGE, 'thumb']));
        }

        $path = $this->metaImage($family);
        $png = $path === null ? null : preg_replace('/\.webp$/', '.png', $path);

        return $path === null ? null : asset(is_file(public_path($png)) ? $png : $path);
    }

    /** Alt text: the image's own alt text, or the product name. */
    public function alt(ProductFamily $family): string
    {
        $alt = $this->approvedImage($family)?->getCustomProperty('alt');

        return is_string($alt) && $alt !== '' ? $alt : $family->product_family_name;
    }

    /** The "image" path in item meta, when that file exists. */
    private function metaImage(ProductFamily $family): ?string
    {
        foreach ($this->items($family) as $item) {
            $path = $item->metaValue('image');
            if (is_string($path) && $path !== '' && is_file(public_path($path))) {
                return $path;
            }
        }

        return null;
    }

    private function approvedImage(ProductFamily $family): ?Media
    {
        if ($media = $family->mainImage()) {
            return $media;
        }

        foreach ($this->items($family) as $item) {
            if ($media = $item->mainImage()) {
                return $media;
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

    private function placeholder(ProductFamily $family): string
    {
        $slug = $family->department?->department_slug;
        $path = "assets/img/placeholders/{$slug}.svg";

        return $slug && is_file(public_path($path)) ? $path : self::FALLBACK;
    }
}
