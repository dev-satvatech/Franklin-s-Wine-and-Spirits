<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** The web address of an uploaded image. */
class MediaUrl
{
    /**
     * On the address the visitor is using, so the image also shows when APP_URL has another host or port.
     *
     * @param  string|null  $conversion  a resized copy; the uploaded file when null or when that copy is missing
     */
    public static function of(?Media $media, ?string $conversion = null): ?string
    {
        $url = $conversion === null ? $media?->getUrl() : $media?->getAvailableUrl([$conversion]);

        return $media?->disk === 'public'
            ? asset('storage/'.ltrim(Str::after($url, Storage::disk('public')->url('')), '/'))
            : $url;
    }
}
