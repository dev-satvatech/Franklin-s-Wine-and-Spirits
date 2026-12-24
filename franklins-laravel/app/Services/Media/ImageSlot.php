<?php

namespace App\Services\Media;

use App\Enums\MediaUsage;

/** One place for an image (or several) on a model, such as a department's banner. Its name is the media collection. */
final readonly class ImageSlot
{
    /**
     * @param  list<string>  $versions  the copies the website needs, by their names in MediaVersions
     * @param  string|null  $column  the model's own column that keeps the path of the (first) image
     */
    public function __construct(
        public string $name,
        public string $label,
        public MediaUsage $usage,
        public array $versions,
        public bool $multiple = false,
        public ?string $column = null,
        public int $minWidth = 100,
        public int $minHeight = 100,
        public bool $square = false,
        public string $hint = '',
    ) {}
}
