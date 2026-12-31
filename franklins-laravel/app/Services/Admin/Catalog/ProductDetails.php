<?php

namespace App\Services\Admin\Catalog;

use App\Enums\ReviewStatus;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Admin\OrderText;
use App\Services\Catalog\ItemOffer;
use App\Services\Catalog\ProductRemover;
use App\Services\Products\ProductImageResolver;
use App\Support\ProductLabels;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** A product's page in the Admin Panel: its sizes, with what BottlePOS says about them. */
class ProductDetails
{
    public function __construct(
        private readonly OrderText $text,
        private readonly ProductRemover $remover,
    ) {}

    /** @return array<string, mixed> */
    public function for(ProductFamily $family): array
    {
        $family->load(['items.posItems', 'brand', 'items.barcodes', 'items.tags.media', ...ProductImageResolver::RELATIONS])
            ->loadCount(['reviews', 'reviews as waiting_count' => fn ($q) => $q->where('product_review_status', ReviewStatus::Pending)]);

        $orders = $this->remover->orders($family->items->modelKeys());
        $sizes = $family->items->sortBy([['product_item_sort_order', 'asc'], ['product_item_id', 'asc']])->map(fn (ProductItem $item) => $this->size($item) + [
            'blocked' => $this->remover->itemProblem($family->items->count()),
            'goes' => 'Its images, tags, barcodes and places on wishlists are deleted too. '.$this->ordersStay(isset($orders[$item->getKey()])).$this->couponsStay([$item->getKey()]).$this->afterDeleting($item->posItems->isNotEmpty()),
        ])->values()->all();

        return [
            'goes' => $this->goesWithFamily($family, array_column($sizes, 'label'), $orders !== []),
            'added' => $this->when($family->product_family_created_at),
            'changed' => $this->when($family->product_family_updated_at),
            'reviews' => $family->reviews_count,
            'waiting' => $family->waiting_count,
            'sizes' => $sizes,
        ];
    }

    /** @return array<string, mixed> */
    public function size(ProductItem $item): array
    {
        $item->loadMissing(['posItems', 'barcodes', 'tags.media', 'media']);
        $offer = ItemOffer::for($item);

        return [
            'item' => $item,
            'label' => ProductLabels::size($item) ?: 'Size #'.$item->getKey(),
            'price' => $offer ? ProductLabels::money($offer->price) : 'No price',
            'stock' => match (true) {
                $offer === null => ['text' => 'Not in BottlePOS', 'css' => 'due'],
                $offer->inStock() => ['text' => number_format($offer->quantity).' in stock', 'css' => 'paid'],
                default => ['text' => 'Out of stock', 'css' => 'refunded'],
            },
            'barcodes' => $item->barcodes->pluck('product_barcode_code_raw')->prepend($item->product_item_gtin)->filter()->unique()->values()->all(),
            'tagIds' => $item->tags->modelKeys(),
            'tags' => $item->tags->sortBy('product_tag_name')->values(),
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

    /** What the popup says goes with the product. @param  list<string>  $labels  of its items */
    private function goesWithFamily(ProductFamily $family, array $labels, bool $sold): string
    {
        $shown = array_slice($labels, 0, 5);
        $more = count($labels) - count($shown);
        $count = count($labels);
        $items = $count === 0 ? '' : 'This also deletes its '.($count === 1 ? 'product item' : "{$count} product items").' ('.implode(', ', $shown).($more > 0 ? " and {$more} more" : '').')'
            .($family->reviews_count > 0 ? ' and '.number_format($family->reviews_count).' '.Str::plural('review', $family->reviews_count) : '').', with all images, tags, barcodes and places on wishlists. ';

        return $items.$this->ordersStay($sold).$this->couponsStay($family->items->modelKeys()).$this->afterDeleting($family->items->contains(fn (ProductItem $item) => $item->posItems->isNotEmpty()));
    }

    private function ordersStay(bool $sold): string
    {
        return $sold ? 'Orders keep their items and prices, but no longer link to the product. ' : '';
    }

    /** @param  list<int>  $items  product item IDs */
    private function couponsStay(array $items): string
    {
        $codes = $this->remover->coupons($items);

        return $codes === [] ? '' : 'It is chosen in the '.Str::plural('coupon', count($codes)).' '.implode(', ', $codes).': a coupon only for deleted products gives no discount. ';
    }

    private function afterDeleting(bool $inBottlePos): string
    {
        return ($inBottlePos ? 'BottlePOS is not changed, so the next import that has it adds it again as a new draft. ' : '').'This can’t be undone.';
    }

    /** The tags that can be put on a size. @return Collection<int, ProductTag> */
    public function tags(): Collection
    {
        return ProductTag::query()->active()->with('media')->orderBy('product_tag_name')->get();
    }

    private function when(mixed $time): string
    {
        return $time ? $this->text->local($time)->format('M j, Y g:i A') : '—';
    }
}
