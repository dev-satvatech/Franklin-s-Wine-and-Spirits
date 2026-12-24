<?php

namespace App\Services\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;

/** media/{use}/{folder}/photo.jpg, with the copies in media/{use}/{folder}/versions/. Older images stay where they are: {id}/. */
class MediaPathGenerator extends DefaultPathGenerator
{
    public function getPath(Media $media): string
    {
        return $media->directory === null ? parent::getPath($media) : $media->directory.'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $media->directory === null ? parent::getPathForConversions($media) : $media->directory.'/versions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $media->directory === null ? parent::getPathForResponsiveImages($media) : $media->directory.'/responsive/';
    }
}
