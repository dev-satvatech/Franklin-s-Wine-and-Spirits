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
     * @param  string|list<string>|null  $version  a resized copy, or several in order of preference; the uploaded file when
     *                                             null or when there is no such copy
     */
    public static function of(?Media $media, string|array|null $version = null): ?string
    {
        $url = $version === null ? $media?->getUrl() : $media?->getAvailableUrl((array) $version);

        return $media?->disk === 'public'
            ? asset('storage/'.ltrim(Str::after($url, Storage::disk('public')->url('')), '/'))
            : $url;
    }
}
