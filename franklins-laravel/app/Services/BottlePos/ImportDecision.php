<?php

namespace App\Services\BottlePos;

use App\Enums\ImportProblem;
use App\Models\PosItem;

/** What an import does with one row. The preview counts these and saves nothing. */
final readonly class ImportDecision
{
    /**
     * @param  PosItem|null  $posItem  the item that has one of the row's stock codes
     * @param  int|null  $productItemId  the product to link it to: its own, or the one with the row's UPC
     * @param  bool  $creates  a new product
     * @param  bool  $saves  whether the POS item itself is saved
     * @param  list<array{ImportProblem, string, string|null}>  $problems  what, the reason in words, and the UPC it is about
     * @param  list<int>  $seen  POS items the row is about, also when it is not saved
     * @param  list<string>  $newGtins  UPCs to add to the product
     */
    public function __construct(
        public ImportRow $row,
        public ?PosItem $posItem = null,
        public ?int $productItemId = null,
        public bool $creates = false,
        public bool $saves = true,
        public array $problems = [],
        public array $seen = [],
        public array $newGtins = [],
    ) {}

    public function failed(): bool
    {
        return array_any($this->problems, fn (array $problem) => $problem[0]->isFailure());
    }

    /** Nothing to save besides "seen now". An item that was switched off because it was missing is switched on again. */
    public function unchanged(): bool
    {
        return $this->saves && $this->posItem !== null && ! $this->creates
            && $this->posItem->product_item_id === $this->productItemId
            && $this->posItem->pos_item_row_hash === $this->row->hash()
            && $this->posItem->pos_item_is_active === $this->row->isActive();
    }
}
