<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Products\ProductImageResolver;
use App\Support\ProductLabels;
use App\Support\Rating;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds the data a product card shows (resources/views/components/frontend/product-card.blade.php).
 * Loads everything a card needs in a fixed number of queries, whatever the number of cards.
 */
class ProductCardBuilder
{
    public function __construct(private readonly ProductImageResolver $images) {}

    /**
     * Cards for these families, in the order given. Families that cannot be sold are skipped.
     * $saleOnly (the On Sale page): the price shown is that of the sizes on sale, with the regular price.
     *
     * @param  list<int>  $ids
     * @return list<array<string, mixed>>
     */
    public function forFamilies(array $ids, bool $saleOnly = false): array
    {
        if ($ids === []) {
            return [];
        }

        $families = $this->load(ProductFamily::query()->whereIn('product_family_id', $ids))->get()->keyBy('product_family_id');

        return array_values(array_filter(array_map(fn ($id) => $families->has($id) ? $this->card($families[$id], $saleOnly) : null, $ids)));
    }

    /**
     * Eager loads for cards and product pages: only published items, with their POS records,
     * images, meta and active tags, plus the review count and average.
     *
     * @param  Builder<ProductFamily>  $query
     * @return Builder<ProductFamily>
     */
    public function load(Builder $query): Builder
    {
        return $query->with([
            'media',
            'department',
            'brand',
            'items' => fn ($q) => $q->where('product_item_status', ProductStatus::Published->value)
                ->orderBy('product_item_sort_order')->orderBy('product_item_id'),
            'items.posItems',
            'items.media',
            'items.meta',
        ])
            ->withCount(['reviews' => fn ($q) => $q->published()])
            ->withAvg(['reviews' => fn ($q) => $q->published()], 'product_review_rating');
    }

    /** @return array<string, mixed>|null */
    public function card(ProductFamily $family, bool $saleOnly = false): ?array
    {
        /** @var Collection<int, ProductItem> $items */
        $offers = $family->items
            ->map(fn (ProductItem $item) => ['item' => $item, 'offer' => ItemOffer::for($item)])
            ->filter(fn ($row) => $row['offer'] !== null)
            ->values();

        if ($offers->isEmpty()) {
            return null;
        }

        $inStock = $offers->filter(fn ($row) => $row['offer']->inStock());
        $priced = $offers;
        if ($saleOnly) {
            $onSale = $offers->filter(fn ($row) => $row['offer']->onSale())->values();
            $priced = $onSale->isNotEmpty() ? $onSale : $offers;
        }
        $pricedInStock = $priced->filter(fn ($row) => $row['offer']->inStock());
        $pool = $pricedInStock->isNotEmpty() ? $pricedInStock : $priced;
        $cheapest = $pool->sortBy(fn ($row) => $row['offer']->price)->first();
        $prices = $priced->map(fn ($row) => $row['offer']->price)->unique();

        $state = match (true) {
            $inStock->isEmpty() => 'sold-out',
            $cheapest['offer']->onSale() => 'sale',
            default => null,
        };

        return [
            'product' => $family->product_family_slug,
            'name' => $family->product_family_name,
            'size' => $offers->count() === 1 ? ProductLabels::size($offers[0]['item']) : $offers->count().' sizes',
            'image' => $this->images->url($family, 'card'),
            'alt' => '',
            'state' => $state,
            'from' => $prices->count() > 1,
            'price' => ProductLabels::money($cheapest['offer']->price),
            'was' => $cheapest['offer']->onSale() ? ProductLabels::money($cheapest['offer']->regular) : null,
            'family_id' => (int) $family->product_family_id,
            // What the heart saves: the size whose price is on the card.
            'wish_item_id' => (int) $cheapest['item']->product_item_id,
            'item_id' => $offers->count() === 1 ? $offers[0]['item']->product_item_id : null,
            'rating' => Rating::from($family->reviews_count, $family->reviews_avg_product_review_rating),
            'placeholder' => $family->department?->department_slug ?? 'spirits',
        ];
    }
}
