<?php

namespace App\Models;

use Database\Factories\SiteNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** One notification on the website's /notifications page. Published while it has a publish date. */
#[Fillable(['site_notification_title', 'site_notification_body', 'site_notification_url'])]
class SiteNotification extends Model implements HasMedia
{
    /** @use HasFactory<SiteNotificationFactory> */
    use HasFactory, InteractsWithMedia;

    public const IMAGE_COLLECTION = 'image';

    protected $primaryKey = 'site_notification_id';

    const CREATED_AT = 'site_notification_created_at';

    const UPDATED_AT = 'site_notification_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['site_notification_published_at' => 'datetime'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGE_COLLECTION)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->useDisk(config('media-library.disk_name'))
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->fit(Fit::Max, 800, 800)
            ->format('webp')
            ->quality(80)
            ->performOnCollections(self::IMAGE_COLLECTION)
            ->nonQueued();
    }

    /** @param  Builder<SiteNotification>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('site_notification_published_at');
    }

    public function isPublished(): bool
    {
        return $this->site_notification_published_at !== null;
    }

    /** On the address the visitor is using, so the image also shows when APP_URL has another host or port. */
    public function imageUrl(): ?string
    {
        $media = $this->getFirstMedia(self::IMAGE_COLLECTION);
        $url = $media?->getAvailableUrl(['card']);

        return $media?->disk === 'public'
            ? asset('storage/'.ltrim(Str::after($url, Storage::disk('public')->url('')), '/'))
            : $url;
    }

    /** The link as a full address, whether it was saved as one or as a page of this site. */
    public function link(): ?string
    {
        $url = $this->site_notification_url;

        return $url !== null && str_starts_with($url, '/') ? url($url) : $url;
    }
}
