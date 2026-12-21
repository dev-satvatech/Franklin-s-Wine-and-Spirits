<?php

namespace App\Services\Catalog;

use App\Models\PosItem;
use App\Models\ProductItem;

/**
 * Price and availability of one product item, from its BottlePOS records only (pos_items).
 * Nothing here is guessed: an item with no active POS record with a price has no offer.
 * Uses the loaded posItems relation when it is there.
 */
final readonly class ItemOffer
{
    public function __construct(
        public float $price,       // what the shopper pays: the sale price when it is lower
        public float $regular,     // the normal price
        public int $quantity,      // units on hand across the item's active POS records
    ) {}

    public static function for(ProductItem $item): ?self
    {
        $records = $item->posItems
            ->filter(fn (PosItem $pos) => $pos->pos_item_is_active && $pos->pos_item_price !== null);

        if ($records->isEmpty()) {
            return null;
        }

        $best = $records->sortBy(fn (PosItem $pos) => self::effective($pos))->first();

        return new self(
            self::effective($best),
            (float) $best->pos_item_price,
            (int) $records->sum(fn (PosItem $pos) => max(0, (int) $pos->pos_item_qty_on_hand)),
        );
    }

    public function onSale(): bool
    {
        return $this->price < $this->regular;
    }

    public function inStock(): bool
    {
        return $this->quantity > 0;
    }

    private static function effective(PosItem $pos): float
    {
        $price = (float) $pos->pos_item_price;
        $sale = $pos->pos_item_sale_price !== null ? (float) $pos->pos_item_sale_price : null;

        return $sale !== null && $sale < $price ? $sale : $price;
    }
}
