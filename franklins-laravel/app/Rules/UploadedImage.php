<?php

namespace App\Rules;

use App\Services\Media\ImageSlot;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * What every uploaded image must be: a JPG, PNG or WebP that this server can resize, and large enough for its place. The file
 * itself is looked at, not its name.
 */
class UploadedImage implements ValidationRule
{
    public const MAX_SIDE = 6000;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function __construct(private readonly ?ImageSlot $slot = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $problem = $value instanceof UploadedFile && $value->isValid() ? $this->problem($value) : 'The image could not be uploaded. It may be larger than this server accepts.';
        if ($problem !== null) {
            $fail($problem);
        }
    }

    private function problem(UploadedFile $file): ?string
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            return 'Choose a JPG, PNG or WebP image.';
        }
        [$width, $height] = $info;
        $size = "This one is {$width} × {$height} px.";

        return match (true) {
            max($width, $height) > self::MAX_SIDE => 'The image can be at most '.self::MAX_SIDE.' px wide and high. '.$size,
            $info[2] === IMAGETYPE_WEBP && $this->isAnimated($file) => 'Moving images can’t be used. Choose a still image.',
            ! $this->fitsInMemory($width, $height) => 'The image has too many pixels for this server. Make it smaller first. '.$size,
            $this->slot !== null && ($width < $this->slot->minWidth || $height < $this->slot->minHeight) => "The image must be at least {$this->slot->minWidth} × {$this->slot->minHeight} px. {$size}",
            $this->slot?->square && abs($width / $height - 1) > 0.05 => 'The image must be square. '.$size,
            default => null,
        };
    }

    /** The image library can't open these. The second byte of a WebP's own header says so. */
    private function isAnimated(UploadedFile $file): bool
    {
        $head = (string) file_get_contents($file->getRealPath(), length: 21);

        return substr($head, 12, 4) === 'VP8X' && (ord($head[20] ?? "\0") & 0x02) !== 0;
    }

    /** Resizing needs the image and a copy uncompressed in memory, about 5 bytes a pixel each. */
    private function fitsInMemory(int $width, int $height): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || $width * $height * 10 < $limit - memory_get_usage();
    }
}
