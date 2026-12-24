<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Support\SiteLink;
use Database\Factories\HomeBannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * One slide of the home page's banner slider: a wide image and, if there is one, a phone image. Every upload gets an
 * optimized WebP copy; home_banner_use_original says which of the two the website loads.
 */
#[Fillable(['home_banner_alt', 'home_banner_url', 'home_banner_is_active', 'home_banner_use_original'])]
class HomeBanner extends Model implements OwnsImages
{
    /** @use HasFactory<HomeBannerFactory> */
    use HasFactory, HasImages;

    public const IMAGE = 'image';

    public const PHONE_IMAGE = 'phone_image';

    /** The optimized copy: of the wide image, of the phone image, and of either before 2026-12-24. */
    private const OPTIMIZED = ['banner', 'phone', 'optimized'];

    /** Collection => the column with the image that came with the website, used until one is uploaded. */
    public const DEFAULTS = [
        self::IMAGE => 'home_banner_default_image',
        self::PHONE_IMAGE => 'home_banner_default_phone_image',
    ];

    protected $primaryKey = 'home_banner_id';

    const CREATED_AT = 'home_banner_created_at';

    const UPDATED_AT = 'home_banner_updated_at';

    protected $attributes = ['home_banner_is_active' => true, 'home_banner_use_original' => false];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'home_banner_sort_order' => 'integer',
            'home_banner_is_active' => 'boolean',
            'home_banner_use_original' => 'boolean',
        ];
    }

    public static function imageSlots(): array
    {
        return [
            new ImageSlot(self::IMAGE, 'Banner image', MediaUsage::Slider, ['banner']),
            new ImageSlot(self::PHONE_IMAGE, 'Phone image', MediaUsage::Slider, ['phone']),
        ];
    }

    public function builtInImage(string $slot): ?string
    {
        return $this->{self::DEFAULTS[$slot]};
    }

    public function forgetBuiltInImage(string $slot): void
    {
        $this->{self::DEFAULTS[$slot]} = null;
        $this->save();
    }

    protected function olderVersions(string $collection): array
    {
        return ['optimized' => ['w' => $collection === self::IMAGE ? 1920 : 800, 'h' => 1200, 'format' => 'webp', 'quality' => 80]];
    }

    /** @param  Builder<HomeBanner>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('home_banner_is_active', true);
    }

    /** @param  Builder<HomeBanner>  $query */
    public function scopeInOrder(Builder $query): void
    {
        $query->orderBy('home_banner_sort_order')->orderBy('home_banner_id');
    }

    /** The address of the file the website loads, or null when there is no such image. */
    public function imageUrl(string $collection = self::IMAGE): ?string
    {
        return $this->imageUrlFor($collection, $this->home_banner_use_original ? null : self::OPTIMIZED);
    }

    /** The size of that file in bytes, or null when the file is missing. */
    public function imageBytes(string $collection = self::IMAGE): ?int
    {
        $media = $this->getFirstMedia($collection);
        if ($media === null) {
            $default = $this->{self::DEFAULTS[$collection]};

            return $default !== null && is_file(public_path($default)) ? filesize(public_path($default)) : null;
        }
        $copy = collect(self::OPTIMIZED)->first(fn (string $name) => $media->hasGeneratedConversion($name));
        if ($this->home_banner_use_original || $copy === null) {
            return $media->size;
        }
        $disk = Storage::disk($media->conversions_disk);
        $path = $media->getPathRelativeToRoot($copy);

        return $disk->exists($path) ? $disk->size($path) : null;
    }

    /** The link as a full address, whether it was saved as one or as a page of this site. */
    public function link(): ?string
    {
        return SiteLink::url($this->home_banner_url);
    }
}
