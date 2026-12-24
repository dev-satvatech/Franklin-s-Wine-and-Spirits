<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Services\Media\SiteImages;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * One setting in the options table. Use App\Services\Settings\OptionService rather than this
 * model directly, so caching (when the cache switch is on) stays correct.
 */
#[Fillable(['option_key', 'option_value'])]
class Option extends Model implements OwnsImages
{
    use HasImages;

    /** The option that owns the images of the whole website; its value is not used. */
    public const SITE_IMAGES = 'site_images';

    public const LOGO = 'logo';

    public const FAVICON = 'favicon';

    public const PLACEHOLDER = 'product_placeholder';

    public const STORE_IMAGE = 'store_image';

    protected $primaryKey = 'option_id';

    const CREATED_AT = 'option_created_at';

    const UPDATED_AT = 'option_updated_at';

    /** Read through App\Services\Media\SiteImages. */
    public static function imageSlots(): array
    {
        return [
            new ImageSlot(self::LOGO, 'Website logo', MediaUsage::Logo, ['logo', 'email_logo'], minWidth: 200, minHeight: 40, hint: 'In the header, in emails and in the Admin Panel. Best a wide PNG or WebP with a see-through background, at least 600 px wide.'),
            new ImageSlot(self::FAVICON, 'Favicon', MediaUsage::Logo, ['icon', 'touch_icon'], minWidth: 48, minHeight: 48, square: true, hint: 'The small icon in browser tabs and on phone home screens. Square, best 512 × 512 px.'),
            new ImageSlot(self::PLACEHOLDER, 'Default product placeholder', MediaUsage::Product, ['thumb', 'card', 'large', 'email'], minWidth: 200, minHeight: 200, hint: 'For products without an image, in departments without a placeholder of their own.'),
            new ImageSlot(self::STORE_IMAGE, 'Store image', MediaUsage::Other, ['card', 'large', 'banner', 'share'], minWidth: 600, minHeight: 300, hint: 'Shows on the home page next to “About Franklin’s”, where the edges are trimmed to fit. Best a wide photo of the storefront or the team, at least 1200 px wide.'),
        ];
    }

    /** Logo, favicon and placeholder have a built-in file each; the store image has none. */
    public function imageFallback(string $slot): ?array
    {
        if ($slot === self::STORE_IMAGE) {
            return null;
        }
        $site = app(SiteImages::class);

        return ['url' => match ($slot) {
            self::LOGO => $site->logo()['url'],
            self::FAVICON => $site->touchIcon(),
            default => $site->placeholder(),
        }, 'note' => 'The one that came with the website shows now'];
    }

    /**
     * Values are saved JSON-encoded so their type survives: "abc", 42, 1.5, true, null, arrays.
     * A value typed into the database by hand that isn't valid JSON is returned as plain text.
     */
    protected function optionValue(): Attribute
    {
        return Attribute::make(
            get: function (?string $raw) {
                if ($raw === null) {
                    return null;
                }

                $decoded = json_decode($raw, true);

                return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
            },
            set: fn (mixed $value) => $value === null
                ? null
                : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
        );
    }
}
