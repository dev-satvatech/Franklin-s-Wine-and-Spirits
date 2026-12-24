<?php

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;
use Spatie\MediaLibrary\Support\FileRemover\DefaultFileRemover;

/**
 * Deletes an image's files once its row is really gone (after the transaction), and only when no other row uses them.
 */
class MediaFileRemover extends DefaultFileRemover
{
    public function removeAllFiles(BaseMedia $media): void
    {
        DB::afterCommit(function () use ($media) {
            if ($media->directory === null) {
                parent::removeAllFiles($media);
            } elseif (! Media::query()->sharing($media)->exists()) {
                Storage::disk($media->disk)->deleteDirectory($media->directory);
            }
        });
    }
}
