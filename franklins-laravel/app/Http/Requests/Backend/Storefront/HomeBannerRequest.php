<?php

namespace App\Http\Requests\Backend\Storefront;

use App\Models\HomeBanner;
use App\Rules\UploadedImage;
use App\Support\SiteLink;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class HomeBannerRequest extends FormRequest
{
    /** Kilobytes. */
    public const MAX_IMAGE = 1024;

    /** Kilobytes. A larger file is allowed, with a note. */
    public const RECOMMENDED_IMAGE = 150;

    /** What the slider is made for, and the narrowest and widest upload. The shape may be 5% off; the slider trims the rest. */
    public const SIZES = [
        HomeBanner::IMAGE => ['width' => 1920, 'height' => 600, 'min' => 1200, 'max' => 3840],
        HomeBanner::PHONE_IMAGE => ['width' => 800, 'height' => 960, 'min' => 600, 'max' => 1600],
    ];

    public const SHAPE_TOLERANCE = 0.05;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $file = ['bail', 'nullable', new UploadedImage, 'max:'.self::MAX_IMAGE];

        return [
            'alt' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:500', SiteLink::RULE],
            'active' => ['required', 'boolean'],
            'use_original' => ['required', 'boolean'],
            HomeBanner::IMAGE => [...($this->route('banner') === null ? ['required'] : []), ...$file, $this->fits(...)],
            HomeBanner::PHONE_IMAGE => [...$file, $this->fits(...)],
            'remove_phone_image' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $large = 'The image can be at most '.(self::MAX_IMAGE / 1024).' MB.';
        $upload = 'The image could not be uploaded. It may be larger than this server accepts.';

        return [
            'url.regex' => SiteLink::MESSAGE,
            'image.required' => 'Choose an image.',
            'image.uploaded' => $upload,
            'phone_image.uploaded' => $upload,
            'image.max' => $large,
            'phone_image.max' => $large,
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['alt' => 'image text', 'url' => 'link', 'phone_image' => 'phone image'];
    }

    /** @return array<string, mixed> by column */
    public function fields(): array
    {
        return [
            'home_banner_alt' => $this->validated('alt'),
            'home_banner_url' => $this->validated('url'),
            'home_banner_is_active' => $this->boolean('active'),
            'home_banner_use_original' => $this->boolean('use_original'),
        ];
    }

    /** @return array<string, UploadedFile|null> by collection */
    public function images(): array
    {
        return [HomeBanner::IMAGE => $this->file(HomeBanner::IMAGE), HomeBanner::PHONE_IMAGE => $this->file(HomeBanner::PHONE_IMAGE)];
    }

    /** The image has the slider's shape and enough pixels. admin-banners.js checks the same before sending. */
    private function fits(string $attribute, mixed $value, Closure $fail): void
    {
        $size = self::SIZES[$attribute];
        [$width, $height] = @getimagesize($value->getRealPath()) ?: [0, 0];
        $shape = $size['width'] / $size['height'];

        if ($width < $size['min'] || $width > $size['max'] || abs($width / max($height, 1) / $shape - 1) > self::SHAPE_TOLERANCE) {
            $fail(self::sizeMessage($attribute, $width, $height));
        }
    }

    public static function sizeMessage(string $attribute, int|string $width, int|string $height): string
    {
        $size = self::SIZES[$attribute];

        return "This image is {$width} × {$height} px. Use {$size['width']} × {$size['height']} px, or the same shape from {$size['min']} to {$size['max']} px wide.";
    }
}
