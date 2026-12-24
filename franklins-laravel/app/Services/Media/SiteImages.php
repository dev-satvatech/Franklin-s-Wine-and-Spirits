<?php

namespace App\Services\Media;

use App\Models\Media;
use App\Models\Option;
use App\Services\Products\ProductImageResolver;
use App\Support\MediaUrl;
use Illuminate\Support\Collection;

/**
 * The website's logo, favicon, default product placeholder and store image, uploaded on the Admin Panel's Settings page.
 * Without an upload, the files that came with the website are used; there is none for the store image. One query per request, however many parts of a page ask.
 */
class SiteImages
{
    private const LOGO = 'assets/img/logo.webp';

    private const PLACEHOLDER = 'assets/img/placeholders/spirits.svg';

    /** @var Collection<string, Media>|null by slot */
    private ?Collection $images = null;

    /** The option that owns them. */
    public static function owner(): Option
    {
        return Option::firstOrCreate(['option_key' => Option::SITE_IMAGES]);
    }

    /** For the header. @return array{url: string, width: int, height: int} */
    public function logo(): array
    {
        $media = $this->image(Option::LOGO);
        if ($media === null) {
            return ['url' => asset(self::LOGO), 'width' => 917, 'height' => 322];
        }
        [$width, $height] = [max(1, (int) $media->getCustomProperty('width')), max(1, (int) $media->getCustomProperty('height'))];
        $scale = $media->hasGeneratedConversion('logo') ? min(1, 600 / $width, 300 / $height) : 1;

        return ['url' => MediaUrl::of($media, 'logo'), 'width' => (int) round($width * $scale), 'height' => (int) round($height * $scale)];
    }

    /** The uploaded file itself, for search engines. */
    public function logoFile(): string
    {
        return MediaUrl::of($this->image(Option::LOGO)) ?? asset('assets/img/logo.png');
    }

    /** 400 × 140 px on white, because mail apps don't show WebP and some darken what is behind a see-through image. */
    public function emailLogo(): string
    {
        return MediaUrl::of($this->image(Option::LOGO), 'email_logo') ?? asset('assets/img/email/logo.png');
    }

    /** For the Admin Panel. */
    public function adminLogo(): string
    {
        return MediaUrl::of($this->image(Option::LOGO), 'logo') ?? asset('assets/img/admin/franklins-logo.png');
    }

    public function favicon(): string
    {
        return MediaUrl::of($this->image(Option::FAVICON), 'icon') ?? asset('assets/img/favicon-32.png');
    }

    public function touchIcon(): string
    {
        return MediaUrl::of($this->image(Option::FAVICON), 'touch_icon') ?? asset('assets/img/apple-touch-icon.png');
    }

    /** The last choice for a product without an image. $size: thumb, card or large. */
    public function placeholder(string $size = 'card'): string
    {
        return MediaUrl::of($this->image(Option::PLACEHOLDER), $size) ?? asset(self::PLACEHOLDER);
    }

    /** Null without an upload: the drawing that came with the website is an SVG, which mail apps don't show. */
    public function emailPlaceholder(): ?string
    {
        return MediaUrl::of($this->image(Option::PLACEHOLDER), 'email');
    }

    /** For the home page's About section. @return array{url: string, srcset: string|null}|null null without an upload */
    public function storeImage(): ?array
    {
        $media = $this->image(Option::STORE_IMAGE);

        return $media === null ? null : [
            'url' => MediaUrl::of($media, ['large', 'banner']),
            'srcset' => ProductImageResolver::srcsetOf($media, ['card', 'large', 'banner']),
        ];
    }

    private function image(string $slot): ?Media
    {
        $this->images ??= Media::query()->where('model_type', (new Option)->getMorphClass())->get()->keyBy('collection_name');

        return $this->images->get($slot);
    }

    /** After an upload in the same request. */
    public function forget(): void
    {
        $this->images = null;
    }
}
