<?php

namespace App\Services\Admin\Catalog;

use App\Enums\ReviewStatus;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Admin\OrderText;
use App\Services\Catalog\ItemOffer;
use App\Services\Products\ProductImageResolver;
use App\Support\ProductLabels;
use Illuminate\Support\Collection;

/** A product's page in the Admin Panel: its sizes, with what BottlePOS says about them. */
class ProductDetails
{
    public function __construct(
        private readonly ProductImageResolver $images,
        private readonly OrderText $text,
    ) {}

    /** @return array<string, mixed> */
    public function for(ProductFamily $family): array
    {
        $family->load(['items.posItems', 'items.barcodes', 'items.tags', ...ProductImageResolver::RELATIONS])
            ->loadCount(['reviews', 'reviews as waiting_count' => fn ($q) => $q->where('product_review_status', ReviewStatus::Pending)]);
        $image = $this->images->url($family, 'card');

        return [
            'image' => $image,
            'hasImage' => ! str_contains($image, '/assets/img/placeholders/'),
            'added' => $this->when($family->product_family_created_at),
            'changed' => $this->when($family->product_family_updated_at),
            'reviews' => $family->reviews_count,
            'waiting' => $family->waiting_count,
            'sizes' => $family->items->sortBy([['product_item_sort_order', 'asc'], ['product_item_id', 'asc']])->map($this->size(...))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function size(ProductItem $item): array
    {
        $item->loadMissing(['posItems', 'barcodes', 'tags']);
        $offer = ItemOffer::for($item);

        return [
            'item' => $item,
            'label' => ProductLabels::size($item) ?: ($item->product_item_web_title ?? 'Size #'.$item->getKey()),
            'price' => $offer ? ProductLabels::money($offer->price) : 'No price',
            'stock' => match (true) {
                $offer === null => ['text' => 'Not in BottlePOS', 'css' => 'due'],
                $offer->inStock() => ['text' => number_format($offer->quantity).' in stock', 'css' => 'paid'],
                default => ['text' => 'Out of stock', 'css' => 'refunded'],
            },
            'barcodes' => $item->barcodes->pluck('product_barcode_code_raw')->prepend($item->product_item_gtin)->filter()->unique()->values()->all(),
            'tagIds' => $item->tags->modelKeys(),
            'tagNames' => $item->tags->pluck('product_tag_name')->sort()->implode(', '),
            'pos' => $item->posItems->map(fn (PosItem $pos) => [
                'id' => $pos->pos_item_bottlepos_id,
                'name' => $pos->pos_item_name,
                'department' => $pos->pos_item_department ?? '—',
                'price' => ProductLabels::money($pos->pos_item_price),
                'sale' => $pos->pos_item_sale_price !== null ? ProductLabels::money($pos->pos_item_sale_price) : '—',
                'stock' => number_format($pos->pos_item_qty_on_hand),
                'active' => $pos->pos_item_is_active ? 'Yes' : 'No',
                'synced' => $this->when($pos->pos_item_last_seen_at),
            ])->all(),
        ];
    }

    /** @return Collection<int, ProductTag> */
    public function tags(): Collection
    {
        return ProductTag::query()->orderBy('product_tag_name')->get();
    }

    private function when(mixed $time): string
    {
        return $time ? $this->text->local($time)->format('M j, Y g:i A') : '—';
    }
}
