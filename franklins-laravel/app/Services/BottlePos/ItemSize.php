<?php

namespace App\Services\BottlePos;

use App\Enums\ImportProblem;

/** What the "Size" column of BottlePOS means on the website: "750ML", "1.75L", "6PK", "12LN" (long-neck bottles), "SINGLE". */
final readonly class ItemSize
{
    private function __construct(
        public ?string $volume = null,
        public ?string $unit = null,
        public int $packCount = 1,
        public ?string $note = null,
        public ?ImportProblem $problem = null,
    ) {}

    public static function parse(string $text): self
    {
        $text = trim($text);
        $size = strtoupper(preg_replace('/\s+/', '', $text));

        return match (true) {
            $size === '' => new self(problem: ImportProblem::NoSize),
            $size === 'SINGLE' => new self,
            // The one size BottlePOS writes without a unit: the tall can of 19.2 oz.
            $size === '19.2' => new self('19.2', 'oz'),
            preg_match('/^(\d{0,6}(?:\.\d{1,2})?)(ML|LT|L|OZ)$/', $size, $m) === 1 && (float) $m[1] > 0 => new self(str_starts_with($m[1], '.') ? '0'.$m[1] : $m[1], $m[2] === 'LT' ? 'l' : strtolower($m[2])),
            preg_match('/^(\d{1,3})(?:PK|LN)$/', $size, $m) === 1 && (int) $m[1] > 0 => new self(packCount: (int) $m[1]),
            default => new self(note: mb_substr($text, 0, 100), problem: ImportProblem::UnknownSize),
        };
    }

    /** @return array<string, mixed> */
    public function fields(): array
    {
        return [
            'product_item_volume' => $this->volume,
            'product_item_volume_unit' => $this->unit,
            'product_item_pack_count' => $this->packCount,
            'product_item_pack_note' => $this->note,
        ];
    }
}
