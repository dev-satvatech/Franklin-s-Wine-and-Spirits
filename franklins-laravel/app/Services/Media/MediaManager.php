<?php

namespace App\Services\Media;

use App\Contracts\OwnsImages;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Exceptions\CouldNotLoadImage;
use Spatie\Image\Image;
use Spatie\MediaLibrary\Conversions\FileManipulator;

/**
 * Every upload, replacement and removal of an image, for every part of the website. One row in the media table is one use of
 * an image. The same image uploaded twice for the same purpose shares its files.
 */
class MediaManager
{
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly MediaSettings $settings,
        private readonly MediaVersions $versions,
        private readonly FileManipulator $copies,
        private readonly SiteImages $site,
    ) {}

    /** Adds an image to a slot that holds several, or replaces the one of a slot that holds one. The file is already validated. */
    public function add(OwnsImages&Model $owner, string $slotName, UploadedFile $file, ?string $alt = null, ?int $position = null): Media
    {
        $slot = $owner::imageSlot($slotName);
        $hash = hash_file('sha256', $file->getRealPath());

        return DB::transaction(function () use ($owner, $slot, $file, $alt, $position, $hash) {
            $media = $this->share($owner, $slot, $hash, $alt, $position) ?? $this->store($owner, $slot, $file, $hash, $alt, $position);
            if (! $slot->multiple) {
                $owner->media()->where('collection_name', $slot->name)->whereKeyNot($media->getKey())->get()->each->delete();
            }
            $this->changed($owner, $slot, 'uploaded');

            return $media;
        });
    }

    /** The image of another entry, for a copy of it. Both share the files. */
    public function reuse(OwnsImages&Model $owner, string $slotName, Media $from): void
    {
        DB::transaction(function () use ($owner, $slotName, $from) {
            $slot = $owner::imageSlot($slotName);
            if ($from->content_hash !== null && $this->share($owner, $slot, $from->content_hash, $from->alt(), null) !== null) {
                $this->changed($owner, $slot, 'reused');
            }
        });
    }

    /** Puts another image in the place of this one, with its position and alt text. */
    public function replace(OwnsImages&Model $owner, Media $old, UploadedFile $file): Media
    {
        return DB::transaction(function () use ($owner, $old, $file) {
            $new = $this->add($owner, $old->collection_name, $file, $old->alt(), $old->order_column);
            Media::query()->whereKey($old->getKey())->first()?->delete();
            $this->changed($owner, $owner::imageSlot($old->collection_name), 'replaced');

            return $new;
        });
    }

    public function remove(OwnsImages&Model $owner, Media $media): void
    {
        DB::transaction(function () use ($owner, $media) {
            $media->delete();
            $this->changed($owner, $owner::imageSlot($media->collection_name), 'deleted');
        });
    }

    /** Leaves the slot empty: its uploads, and the image that came with the website. */
    public function clear(OwnsImages&Model $owner, string $slotName): void
    {
        DB::transaction(function () use ($owner, $slotName) {
            $owner->media()->where('collection_name', $slotName)->get()->each->delete();
            $owner->forgetBuiltInImage($slotName);
            $this->changed($owner, $owner::imageSlot($slotName), 'cleared');
        });
    }

    /**
     * @param  list<int>  $ids  every image of the slot, in the new order
     *
     * @throws ValidationException when an image was added or deleted after the page was opened
     */
    public function reorder(OwnsImages&Model $owner, string $slotName, array $ids): void
    {
        DB::transaction(function () use ($owner, $slotName, $ids) {
            $images = $owner->media()->where('collection_name', $slotName)->lockForUpdate()->get()->keyBy('id');
            if (count($ids) !== $images->count() || $images->except($ids)->isNotEmpty()) {
                throw ValidationException::withMessages(['order' => 'The images have changed. Refresh the page and try again.']);
            }
            foreach (array_values($ids) as $i => $id) {
                $images[$id]->order_column = $i + 1;
                $images[$id]->save();
            }
            $this->changed($owner, $owner::imageSlot($slotName), 'reordered');
        });
    }

    public function describe(Media $media, ?string $alt): void
    {
        $media->setCustomProperty('alt', trim((string) $alt));
        $media->save();
    }

    /**
     * Makes the copies again with today's settings, and moves an older image from its {id}/ folder to the folder of its use.
     * The uploaded file itself is never changed.
     *
     * @return bool false when the uploaded file is missing
     */
    public function refresh(Media $media): bool
    {
        $disk = Storage::disk($media->disk);
        if (! $disk->exists($media->getPathRelativeToRoot())) {
            Log::warning('An image file is missing', ['media' => $media->getKey(), 'path' => $media->getPathRelativeToRoot()]);

            return false;
        }
        $owner = $media->model;
        if (! $owner instanceof OwnsImages) {
            return true;
        }

        if ($media->directory === null) {
            $old = $media->getKey();
            $directory = $this->newDirectory($owner::imageSlot($media->collection_name));
            $disk->copy($media->getPathRelativeToRoot(), $directory.'/'.$media->file_name);
            $media->directory = $directory;
            $media->content_hash = hash('sha256', $disk->get($directory.'/'.$media->file_name));
            $this->remake($media, $owner);
            $disk->deleteDirectory((string) $old);
        } else {
            $before = $disk->files($media->directory.'/versions');
            $kept = [];
            foreach (Media::query()->sharing($media)->with('model')->get() as $row) {
                if ($row->model instanceof OwnsImages) {
                    $this->remake($row, $row->model);
                    foreach ($row->getMediaConversionNames() as $name) {
                        $kept[] = $row->getPathRelativeToRoot($name);
                    }
                }
            }
            $disk->delete(array_values(array_diff($before, $kept)));
        }
        $this->syncColumn($owner, $owner::imageSlot($media->collection_name));

        return true;
    }

    private function remake(Media $media, OwnsImages $owner): void
    {
        $media->setCustomProperty('versions', $this->versions->for($owner::imageSlot($media->collection_name)));
        $media->generated_conversions = [];
        $media->save();
        $this->copies->createDerivedFiles($media);
    }

    /** The same image was uploaded for the same purpose before: use its files again. */
    private function share(OwnsImages&Model $owner, ImageSlot $slot, string $hash, ?string $alt, ?int $position): ?Media
    {
        // Locked, so that the files can't be deleted meanwhile.
        $twin = Media::query()->where('content_hash', $hash)->where('disk', config('media-library.disk_name'))
            ->where('directory', 'like', $slot->usage->directory().'/%')->lockForUpdate()->first();
        if ($twin === null || ! Storage::disk($twin->disk)->exists($twin->getPathRelativeToRoot())) {
            return null;
        }

        $media = $twin->replicate(['uuid', 'order_column']);
        $media->uuid = (string) Str::uuid();
        $media->collection_name = $slot->name;
        $media->order_column = $position;
        $media->model()->associate($owner);
        $recipes = $this->versions->for($slot);
        $same = $recipes == $twin->versions();
        $media->setCustomProperty('versions', $recipes);
        $media->setCustomProperty('alt', trim((string) $alt));
        if (! $same) {
            $media->generated_conversions = [];
        }
        $media->save();
        if (! $same) {
            $this->copies->createDerivedFiles($media);
        }

        return $media;
    }

    private function store(OwnsImages&Model $owner, ImageSlot $slot, UploadedFile $file, string $hash, ?string $alt, ?int $position): Media
    {
        $extension = self::EXTENSIONS[$file->getMimeType()];
        $name = Str::limit(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), '-_'), 80, '') ?: 'image';
        // The library needs the right ending, and it takes the file away afterwards.
        $source = tempnam(sys_get_temp_dir(), 'img').'.'.$extension;
        copy($file->getRealPath(), $source);
        if (! $this->settings->keepOriginal()) {
            $largest = $this->versions->largest();
            [$width, $height] = getimagesize($source);
            if (max($width, $height) > $largest) {
                Image::load($source)->fit(Fit::Max, $largest, $largest)->quality(90)->save();
            }
        }
        [$width, $height] = getimagesize($source);
        $directory = $this->newDirectory($slot);
        // A rollback takes the row away, not the files.
        DB::afterRollBack(fn () => Storage::disk(config('media-library.disk_name'))->deleteDirectory($directory));

        try {
            return $owner->addMedia($source)
                ->usingName($name)
                ->usingFileName($name.'.'.$extension)
                ->withAttributes(['directory' => $directory, 'content_hash' => $hash])
                ->withCustomProperties(['width' => $width, 'height' => $height, 'alt' => trim((string) $alt)])
                ->setOrder($position)
                ->toMediaCollection($slot->name);
        } catch (CouldNotLoadImage) {
            throw ValidationException::withMessages(['images' => 'This image can’t be opened. Save it again as a JPG, PNG or WebP and try once more.']);
        } finally {
            @unlink($source);
            @unlink(Str::beforeLast($source, '.'));
        }
    }

    private function newDirectory(ImageSlot $slot): string
    {
        return $slot->usage->directory().'/'.Str::lower(Str::random(12));
    }

    private function changed(OwnsImages&Model $owner, ImageSlot $slot, string $what): void
    {
        $owner->unsetRelation('media');
        $this->site->forget();
        $this->syncColumn($owner, $slot);
        Log::info('Image '.$what, ['owner' => $owner->getMorphClass(), 'id' => $owner->getKey(), 'image' => $slot->name, 'staff' => auth()->id()]);
    }

    /** The model's own column keeps the path of the (first) uploaded image, for anything that reads the table directly. */
    private function syncColumn(OwnsImages&Model $owner, ImageSlot $slot): void
    {
        if ($slot->column === null) {
            return;
        }
        $media = $owner->media()->where('collection_name', $slot->name)->orderBy('order_column')->orderBy('id')->first();
        $path = $media === null ? null : 'storage/'.$media->getPathRelativeToRoot();
        $current = $owner->{$slot->column};
        // Without an upload, an image that came with the website stays.
        if ($path === null && is_string($current) && ! str_starts_with($current, 'storage/')) {
            return;
        }
        if ($current !== $path) {
            $owner->newQuery()->whereKey($owner->getKey())->update([$slot->column => $path]);
            $owner->setRawAttributes([$slot->column => $path] + $owner->getAttributes());
            $owner->syncOriginalAttribute($slot->column);
        }
    }
}
