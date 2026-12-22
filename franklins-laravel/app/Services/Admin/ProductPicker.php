<?php

namespace App\Services\Admin;

use App\Enums\ProductStatus;
use App\Models\ProductItem;
use App\Services\Cart\CartService;
use App\Services\Catalog\SearchTerms;
use Illuminate\Database\Eloquent\Builder;

/** "Add a product" while editing an order: published sizes that are in stock, by name, UPC or POS ID. */
class ProductPicker
{
    private const LIMIT = 8;

    public function __construct(private readonly CartService $carts) {}

    /** @return list<array{id: int, name: string, meta: string, cents: int, price: string, image: string, stock: int}> */
    public function search(string $term): array
    {
        $text = SearchTerms::clean($term);
        if ($text === null) {
            return [];
        }

        return ProductItem::query()
            ->with(['family.department', 'family.category.parent', 'family.media', 'family.items.media', 'family.items.meta', 'media', 'meta', 'posItems'])
            ->where('product_item_status', ProductStatus::Published)
            ->whereHas('family', fn (Builder $q) => $q->where('product_family_status', ProductStatus::Published))
            ->whereHas('posItems', fn (Builder $q) => $q->where('pos_item_is_active', true)->where('pos_item_qty_on_hand', '>', 0))
            ->where(fn (Builder $any) => $any
                ->whereIn('product_item_gtin', SearchTerms::gtin($text))
                ->orWhereHas('posItems', fn (Builder $q) => $q->where('pos_item_bottlepos_id', $text))
                ->orWhereHas('family', function (Builder $q) use ($text) {
                    foreach (SearchTerms::words($text) as $word) {
                        $q->whereRaw("product_family_name LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($word)]);
                    }
                }))
            ->orderBy('product_family_id')->orderBy('product_item_sort_order')->orderBy('product_item_id')
            ->limit(self::LIMIT)->get()
            ->map(function (ProductItem $item) {
                $pos = $this->carts->sellableRecord($item);
                if ($pos === null || $pos->pos_item_qty_on_hand < 1) {
                    return null;
                }
                $line = $this->carts->lineFor($pos->setRelation('productItem', $item), 1);

                return [
                    'id' => $item->getKey(),
                    'name' => $line->name,
                    'meta' => implode(' · ', array_filter([$line->sizeLabel, 'UPC '.($item->product_item_gtin ?: '—'), 'POS ID '.$pos->pos_item_bottlepos_id])),
                    'cents' => $line->unitCents,
                    'price' => $line->unit(),
                    'image' => $line->image,
                    'stock' => (int) $pos->pos_item_qty_on_hand,
                ];
            })->filter()->values()->all();
    }
}
