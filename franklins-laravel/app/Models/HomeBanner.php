<?php

namespace App\Models;

use App\Support\MediaUrl;
use App\Support\SiteLink;
use Database\Factories\HomeBannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One slide of the home page's banner slider: a wide image and, if there is one, a phone image. Every upload gets an
 * optimized WebP copy; home_banner_use_original says which of the two the website loads.
 */
#[Fillable(['home_banner_alt', 'home_banner_url', 'home_banner_is_active', 'home_banner_use_original'])]
class HomeBanner extends Model implements HasMedia
{
    /** @use HasFactory<HomeBannerFactory> */
    use HasFactory, InteractsWithMedia;

    public const IMAGE = 'image';

    public const PHONE_IMAGE = 'phone_image';

    /** The name of the optimized copy, for both images. */
    private const OPTIMIZED = 'optimized';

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

    public function registerMediaCollections(): void
    {
        foreach ([self::IMAGE, self::PHONE_IMAGE] as $collection) {
            $this->addMediaCollection($collection)
                ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->useDisk(config('media-library.disk_name'))
                ->singleFile();
        }
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach ([self::IMAGE => [1920, 1200], self::PHONE_IMAGE => [800, 1200]] as $collection => [$width, $height]) {
            $this->addMediaConversion(self::OPTIMIZED)
                ->fit(Fit::Max, $width, $height)
                ->format('webp')
                ->quality(80)
                ->performOnCollections($collection)
                ->nonQueued();
        }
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
        $media = $this->getFirstMedia($collection);
        if ($media !== null) {
            return MediaUrl::of($media, $this->home_banner_use_original ? null : self::OPTIMIZED);
        }
        $default = $this->{self::DEFAULTS[$collection]};

        return $default === null ? null : asset($default);
    }

    /** The size of that file in bytes, or null when the file is missing. */
    public function imageBytes(string $collection = self::IMAGE): ?int
    {
        $media = $this->getFirstMedia($collection);
        if ($media === null) {
            $default = $this->{self::DEFAULTS[$collection]};

            return $default !== null && is_file(public_path($default)) ? filesize(public_path($default)) : null;
        }
        if ($this->home_banner_use_original || ! $media->hasGeneratedConversion(self::OPTIMIZED)) {
            return $media->size;
        }
        $disk = Storage::disk($media->conversions_disk);
        $path = $media->getPathRelativeToRoot(self::OPTIMIZED);

        return $disk->exists($path) ? $disk->size($path) : null;
    }

    /** The link as a full address, whether it was saved as one or as a page of this site. */
    public function link(): ?string
    {
        return SiteLink::url($this->home_banner_url);
    }
}
