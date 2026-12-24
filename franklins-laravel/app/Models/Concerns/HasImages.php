<?php

namespace App\Models\Concerns;

use App\Models\Media;
use App\Services\Media\ImageSlot;
use App\Services\Media\MediaVersions;
use App\Support\MediaUrl;
use InvalidArgumentException;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/** Images from the media table for a model that implements OwnsImages. Uploads go through App\Services\Media\MediaManager. */
trait HasImages
{
    use InteractsWithMedia;

    public static function imageSlot(string $name): ImageSlot
    {
        foreach (static::imageSlots() as $slot) {
            if ($slot->name === $name) {
                return $slot;
            }
        }

        throw new InvalidArgumentException('There is no image slot ['.$name.'] on '.static::class.'.');
    }

    public function registerMediaCollections(): void
    {
        foreach (static::imageSlots() as $slot) {
            $collection = $this->addMediaCollection($slot->name)
                ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->useDisk(config('media-library.disk_name'));
            if (! $slot->multiple) {
                $collection->singleFile();
            }
        }
    }

    public function registerMediaConversions(?BaseMedia $media = null): void
    {
        $recipes = $media instanceof Media ? $media->versions() ?? $this->olderVersions($media->collection_name) : [];
        foreach ($recipes as $name => $recipe) {
            MediaVersions::apply($this->addMediaConversion($name), $recipe);
        }
    }

    /**
     * The address of a slot's (first) image, or null when there is none.
     *
     * @param  string|list<string>|null  $version  the copy to use, or several in order of preference; null: the uploaded file
     */
    public function imageUrlFor(string $slot, string|array|null $version = null): ?string
    {
        if ($media = $this->getFirstMedia($slot)) {
            return MediaUrl::of($media, $version);
        }
        $path = $this->builtInImage($slot);

        return $path === null ? null : asset($path);
    }

    /** What the website shows while the slot is empty, for the Admin Panel. @return array{url: string, note: string}|null */
    public function imageFallback(string $slot): ?array
    {
        return null;
    }

    public function builtInImage(string $slot): ?string
    {
        $column = static::imageSlot($slot)->column;
        $path = $column === null ? null : $this->{$column};

        // storage/ paths belong to uploads; without a row in the media table there is no such image any more.
        return is_string($path) && $path !== '' && ! str_starts_with($path, 'storage/') && is_file(public_path($path)) ? $path : null;
    }

    public function forgetBuiltInImage(string $slot): void
    {
        $column = static::imageSlot($slot)->column;
        if ($column !== null && $this->{$column} !== null) {
            $this->{$column} = null;
            $this->save();
        }
    }

    /** How the copies of images from before 2026-12-24 were made. @return array<string, array<string, mixed>> */
    protected function olderVersions(string $collection): array
    {
        return [];
    }
}
