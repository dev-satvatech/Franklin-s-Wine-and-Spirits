<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Approved website images for product families and product items (Spatie Media Library, D046).
 *
 * Collection "images": JPEG, PNG or WebP, in display order (the first is the main image). Each upload gets
 * three WebP copies matching the sizes the site already uses (200, 400 and 800 px wide) and a small square PNG
 * for emails, because Outlook does not show WebP. The alt text is stored as the custom property "alt".
 */
trait HasProductImages
{
    use InteractsWithMedia;

    public const IMAGE_COLLECTION = 'images';

    /** Conversion name => width in pixels. */
    public const IMAGE_SIZES = ['thumb' => 200, 'card' => 400, 'large' => 800];

    /** Name and width of the copy for emails. */
    public const EMAIL_IMAGE = 'email';

    public const EMAIL_IMAGE_SIZE = 160;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGE_COLLECTION)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->useDisk(config('media-library.disk_name'));
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::IMAGE_SIZES as $name => $width) {
            $this->addMediaConversion($name)
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(80)
                ->performOnCollections(self::IMAGE_COLLECTION)
                ->nonQueued();
        }

        $this->addMediaConversion(self::EMAIL_IMAGE)
            ->fit(Fit::Fill, self::EMAIL_IMAGE_SIZE, self::EMAIL_IMAGE_SIZE, backgroundColor: '#ffffff')
            ->format('png')
            ->performOnCollections(self::IMAGE_COLLECTION)
            ->nonQueued();
    }

    /** The main approved image, or null. */
    public function mainImage(): ?Media
    {
        return $this->getFirstMedia(self::IMAGE_COLLECTION);
    }
}
