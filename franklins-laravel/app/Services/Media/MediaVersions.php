<?php

namespace App\Services\Media;

use App\Models\Media;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\Conversions\Conversion;

/**
 * The copies made of an uploaded image. What they looked like when they were made is kept with each image (custom property
 * "versions"), because the media library works out a copy's file name from it: changing a setting must not break the
 * addresses of images that were uploaded before.
 */
class MediaVersions
{
    /** Copies something else depends on, whatever the settings are: emails need a PNG on white, browsers a small icon. */
    private const FIXED = [
        'email' => ['w' => 160, 'h' => 160, 'format' => 'png', 'fill' => true],
        'email_logo' => ['w' => 400, 'h' => 140, 'format' => 'png', 'fill' => true],
        'icon' => ['w' => 32, 'h' => 32, 'format' => 'png'],
        'touch_icon' => ['w' => 180, 'h' => 180, 'format' => 'png', 'fill' => true],
    ];

    public function __construct(private readonly MediaSettings $settings) {}

    /**
     * The recipe of each copy with today's settings.
     *
     * @return array<string, array{w: int, h: int, format: string|null, quality: int, fill?: bool}>
     */
    public function for(ImageSlot $slot): array
    {
        $recipes = [];
        foreach ($slot->versions as $name) {
            if (isset(self::FIXED[$name])) {
                $recipes[$name] = self::FIXED[$name] + ['quality' => 90];
            } elseif ($this->settings->optimize()) {
                [$w, $h] = $this->box($name);
                // Null: the format of the upload. Shared links always use it, because some apps don't show WebP.
                $recipes[$name] = ['w' => $w, 'h' => $h, 'format' => $this->settings->webp() && $name !== 'share' ? 'webp' : null, 'quality' => $this->settings->quality()];
            }
        }

        return $recipes;
    }

    /** The largest side a new upload is scaled down to when originals are not kept. */
    public function largest(): int
    {
        return max($this->settings->width('banner'), $this->settings->width('large'));
    }

    /** Sets up one copy from its recipe. The shape of the image never changes, and it is never enlarged. */
    public static function apply(Conversion $conversion, array $recipe): void
    {
        if ($recipe['fill'] ?? false) {
            $conversion->fit(Fit::Fill, $recipe['w'], $recipe['h'], backgroundColor: '#ffffff');
        } else {
            $conversion->fit(Fit::Max, $recipe['w'], $recipe['h']);
        }
        $recipe['format'] === null ? $conversion->keepOriginalImageFormat() : $conversion->format($recipe['format']);
        $conversion->quality($recipe['quality'])->nonQueued();
    }

    /** @return array{int, int} */
    private function box(string $name): array
    {
        return match ($name) {
            'banner' => [$this->settings->width('banner'), 1200],
            'phone' => [$this->settings->width('phone'), 1200],
            'share' => [1200, 1200],
            'logo' => [600, 300],
            default => [$this->settings->width($name), $this->settings->width($name)],
        };
    }
}
