<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Services\Media\MediaVersions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * One use of an uploaded image: which model and place it belongs to, its file, and the copies made of it. Two rows may share
 * one folder, when the same image was uploaded twice; the files go when the last of them goes (MediaFileRemover).
 *
 * @property string|null $directory folder on the disk; null for images from before 2026-12-24, which are in a folder named after the id
 * @property string|null $content_hash sha256 of the uploaded file
 */
class Media extends BaseMedia
{
    protected static function booted(): void
    {
        // However an image is added, it lands in the folder of its use and remembers how its copies were made.
        static::creating(function (Media $media) {
            $owner = Relation::getMorphedModel($media->model_type) ?? $media->model_type;
            if (! is_a($owner, OwnsImages::class, true)) {
                return;
            }
            $slot = $owner::imageSlot($media->collection_name);
            $media->directory ??= $slot->usage->directory().'/'.Str::lower(Str::random(12));
            if (! $media->hasCustomProperty('versions')) {
                $media->setCustomProperty('versions', app(MediaVersions::class)->for($slot));
            }
        });
    }

    /** @return array<string, array<string, mixed>>|null null for images from before 2026-12-24 */
    public function versions(): ?array
    {
        return $this->getCustomProperty('versions');
    }

    /** Every row that uses the same files, this one included. @param  Builder<Media>  $query */
    public function scopeSharing(Builder $query, Media $media): void
    {
        $media->directory === null
            ? $query->whereKey($media->getKey())
            : $query->where('disk', $media->disk)->where('directory', $media->directory);
    }

    public function alt(): string
    {
        return (string) $this->getCustomProperty('alt', '');
    }
}
