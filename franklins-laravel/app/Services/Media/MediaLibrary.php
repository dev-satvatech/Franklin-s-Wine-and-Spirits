<?php

namespace App\Services\Media;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Media;
use Illuminate\Support\Facades\DB;

/** All uploaded images together: how many there are of each kind, and bringing older ones up to today's media settings. */
class MediaLibrary
{
    public function __construct(private readonly MediaManager $media, private readonly MediaVersions $versions) {}

    /**
     * Uploads per folder. An image that is used twice counts twice, its file once.
     *
     * @return array{rows: list<array{label: string, directory: string, images: int, bytes: int}>, images: int, bytes: int}
     */
    public function usage(): array
    {
        $files = DB::table('media')->selectRaw('directory, COUNT(*) AS images, MAX(size) AS bytes')->whereNotNull('directory')->groupBy('directory')->get();
        $older = DB::table('media')->whereNull('directory')->selectRaw('COUNT(*) AS images, COALESCE(SUM(size), 0) AS bytes')->first();

        $rows = [];
        foreach (MediaUsage::cases() as $usage) {
            $mine = $files->filter(fn ($file) => str_starts_with($file->directory, $usage->directory().'/'));
            $rows[] = ['label' => $usage->label(), 'directory' => $usage->directory().'/', 'images' => (int) $mine->sum('images'), 'bytes' => (int) $mine->sum('bytes')];
        }
        if ($older->images > 0) {
            $rows[] = ['label' => 'From before the folders', 'directory' => 'moved when you update the images', 'images' => (int) $older->images, 'bytes' => (int) $older->bytes];
        }

        return ['rows' => $rows, 'images' => array_sum(array_column($rows, 'images')), 'bytes' => array_sum(array_column($rows, 'bytes'))];
    }

    /**
     * Makes the copies of existing images again where the settings changed since, and moves older images to their folder. In
     * short steps, so that a shared server doesn't stop it halfway.
     *
     * @param  int  $after  continue after this image
     * @param  int|null  $seconds  stop after about this long; null: go on to the end
     * @return array{after: int, left: int, updated: int, missing: int} left: images not looked at yet
     */
    public function update(int $after = 0, ?int $seconds = 5, bool $force = false): array
    {
        $end = $seconds === null ? null : microtime(true) + $seconds;
        $updated = $missing = 0;

        while ($media = Media::query()->where('id', '>', $after)->orderBy('id')->with('model')->first()) {
            $after = $media->id;
            if ($force || ! $this->isCurrent($media)) {
                $this->media->refresh($media) ? $updated++ : $missing++;
            }
            if ($end !== null && microtime(true) >= $end) {
                break;
            }
        }

        return ['after' => $after, 'left' => Media::query()->where('id', '>', $after)->count(), 'updated' => $updated, 'missing' => $missing];
    }

    private function isCurrent(Media $media): bool
    {
        if (! $media->model instanceof OwnsImages) {
            return true;
        }
        $recipes = $this->versions->for($media->model::imageSlot($media->collection_name));

        return $media->directory !== null && $media->versions() == $recipes
            && collect($recipes)->keys()->every(fn (string $name) => $media->hasGeneratedConversion($name));
    }
}
