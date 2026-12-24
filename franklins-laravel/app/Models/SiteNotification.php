<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Support\SiteLink;
use Database\Factories\SiteNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** One notification on the website's /notifications page. Published while it has a publish date. */
#[Fillable(['site_notification_title', 'site_notification_body', 'site_notification_url'])]
class SiteNotification extends Model implements OwnsImages
{
    /** @use HasFactory<SiteNotificationFactory> */
    use HasFactory, HasImages;

    public const IMAGE_COLLECTION = 'image';

    protected $primaryKey = 'site_notification_id';

    const CREATED_AT = 'site_notification_created_at';

    const UPDATED_AT = 'site_notification_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['site_notification_published_at' => 'datetime'];
    }

    public static function imageSlots(): array
    {
        return [new ImageSlot(self::IMAGE_COLLECTION, 'Image', MediaUsage::WebsiteNotification, ['large', 'card'])];
    }

    protected function olderVersions(string $collection): array
    {
        return ['card' => ['w' => 800, 'h' => 800, 'format' => 'webp', 'quality' => 80]];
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

    public function imageUrl(): ?string
    {
        return $this->imageUrlFor(self::IMAGE_COLLECTION, ['large', 'card']);
    }

    /** The link as a full address, whether it was saved as one or as a page of this site. */
    public function link(): ?string
    {
        return SiteLink::url($this->site_notification_url);
    }
}
