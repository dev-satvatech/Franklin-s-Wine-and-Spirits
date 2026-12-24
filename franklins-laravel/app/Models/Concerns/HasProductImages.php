<?php

namespace App\Models\Concerns;

use App\Models\Media;

/**
 * Approved website images for product families and product items: collection "images", in display order (the first is the
 * main image). The email copy is a PNG because Outlook does not show WebP.
 */
trait HasProductImages
{
    use HasImages;

    public const IMAGE_COLLECTION = 'images';

    /** Copies on the website => their usual width. */
    public const IMAGE_SIZES = ['thumb' => 200, 'card' => 400, 'large' => 800];

    /** The copy for emails. */
    public const EMAIL_IMAGE = 'email';

    private const IMAGE_VERSIONS = ['thumb', 'card', 'large', self::EMAIL_IMAGE];

    /** The main approved image, or null. */
    public function mainImage(): ?Media
    {
        return $this->getFirstMedia(self::IMAGE_COLLECTION);
    }

    protected function olderVersions(string $collection): array
    {
        return array_map(fn (int $width) => ['w' => $width, 'h' => $width, 'format' => 'webp', 'quality' => 80], self::IMAGE_SIZES)
            + [self::EMAIL_IMAGE => ['w' => 160, 'h' => 160, 'format' => 'png', 'quality' => 90, 'fill' => true]];
    }
}
