<?php

namespace App\Contracts;

use App\Services\Media\ImageSlot;
use Spatie\MediaLibrary\HasMedia;

/** A model with images in the media table. The trait App\Models\Concerns\HasImages does the work; the model lists its slots. */
interface OwnsImages extends HasMedia
{
    /** @return list<ImageSlot> */
    public static function imageSlots(): array;

    public static function imageSlot(string $name): ImageSlot;

    /** The image that was there before uploads existed: a file in public/, used until one is uploaded. */
    public function builtInImage(string $slot): ?string;

    /** @return array{url: string, note: string}|null */
    public function imageFallback(string $slot): ?array;

    /** Stops using that image. The file itself stays. */
    public function forgetBuiltInImage(string $slot): void;
}
