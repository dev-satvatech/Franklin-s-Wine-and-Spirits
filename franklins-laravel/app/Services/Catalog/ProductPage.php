<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Products\ProductImageResolver;
use App\Support\ProductLabels;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data for one product family page (/product/{slug}): every size that can be sold, each with its own
 * price and availability from BottlePOS, plus the family's website content and two product rows.
 *
 * A size is offered only when it is published and has an active BottlePOS record. Stock is shown as
 * in stock or out of stock only (D047); the quantity a shopper can pick is capped at what is on hand.
 */
class ProductPage
{
    /** Most a shopper can pick at once on the product page (the design's limit). */
    public const MAX_QTY = 12;

    private const ROW_SIZE = 5;

    public function __construct(
        private readonly ProductCardBuilder $cards,
        private readonly ProductImageResolver $images,
    ) {}

    /** A published family with this slug and at least one size for sale, or null. */
    public function find(string $slug): ?ProductFamily
    {
        return $this->cards->load(ProductFamily::query())
            ->where('product_family_slug', $slug)
            ->where('product_family_status', ProductStatus::Published->value)
            ->with('category.parent')
            ->first();
    }

    /**
     * @param  string|null  $askedSize  the ?size= label from the address, if any
     * @return array<string, mixed>|null view data for frontend.products.show; null when nothing is for sale
     */
    public function build(ProductFamily $family, ?string $askedSize = null): ?array
    {
        $sizes = $family->items
            ->map(fn (ProductItem $item) => $this->size($item))
            ->filter()
            ->values();

        if ($sizes->isEmpty()) {
            return null;
        }

        $selected = $sizes->firstWhere('label', $askedSize)
            ?? $sizes->firstWhere('in_stock', true)
            ?? $sizes->first();
        $item = $selected['item'];

        $department = $family->department;
        $category = $family->category;
        $breadcrumbs = array_values(array_filter([
            $department ? ['label' => $department->department_name, 'url' => '/shop/'.$department->department_slug] : null,
            $category?->parent ? ['label' => $category->parent->category_name, 'url' => '/shop/'.$department->department_slug.'/'.$category->parent->category_slug] : null,
            $category && ! $category->parent ? ['label' => $category->category_name, 'url' => '/shop/'.$department->department_slug.'/'.$category->category_slug] : null,
        ]));

        $brand = $family->brand;
        $brandUrl = $brand && $department
            ? '/shop/'.$department->department_slug.'?'.(new ShopFilters(['brands' => [$brand->brand_name]]))->toQueryString()
            : null;

        $image = $this->images->url($family, 'large');

        return [
            'family' => $family,
            'slug' => $family->product_family_slug,
            'name' => $family->product_family_name,
            'meta' => [
                'title' => $family->product_family_meta_title ?: $family->product_family_name." | Franklin's Wine and Spirits",
                'description' => (string) ($family->product_family_meta_description ?: $family->product_family_description),
            ],
            'breadcrumbs' => $breadcrumbs,
            'brand' => $brand?->brand_name,
            'brandUrl' => $brandUrl,
            'image' => $image,
            'imageAlt' => $this->images->alt($family),
            'hasPhoto' => ! str_contains($image, '/assets/img/placeholders/'),
            'placeholder' => $department?->department_slug ?? 'spirits',
            'metaLine' => implode(' · ', array_filter([
                $item->product_item_subtype,
                implode(', ', array_filter([$item->product_item_state, $item->product_item_country])),
                $item->product_item_abv !== null ? ProductLabels::abv($item->product_item_abv).' ABV' : null,
            ])),
            'optionLabel' => $sizes->contains(fn ($s) => $s['item']->product_item_volume === null) ? 'Option' : 'Size',
            'sizes' => $sizes->map(fn ($s) => array_diff_key($s, ['item' => 1]))->all(),
            'selected' => array_diff_key($selected, ['item' => 1]),
            'description' => $family->product_family_description,
            'tastingNotes' => $family->product_family_tasting_notes,
            'details' => $this->details($family, $item),
            'moreFromBrand' => $brand ? $this->row(
                ProductFamily::query()->where('brand_id', $brand->brand_id),
                $family,
            ) : [],
            'alsoLike' => $this->row(
                $category
                    ? ProductFamily::query()->where('category_id', $category->category_id)
                    : ProductFamily::query()->where('department_id', $family->department_id),
                $family,
            ),
            'shopAll' => $category
                ? ['url' => '/shop/'.$department->department_slug.'/'.$category->category_slug, 'label' => 'Shop all '.mb_strtolower($category->category_name)]
                : ($department ? ['url' => '/shop/'.$department->department_slug, 'label' => 'Shop all '.mb_strtolower($department->department_name)] : null),
        ];
    }

    /** One size option, or null when it cannot be sold. */
    private function size(ProductItem $item): ?array
    {
        $offer = ItemOffer::for($item);
        if ($offer === null) {
            return null;
        }

        return [
            'item' => $item,
            'item_id' => $item->product_item_id,
            'label' => ProductLabels::size($item) ?: ($item->product_item_web_title ?? 'Standard'),
            'price' => ProductLabels::money($offer->price),
            'was' => $offer->onSale() ? ProductLabels::money($offer->regular) : null,
            'save' => $offer->onSale() ? ProductLabels::money($offer->regular - $offer->price) : null,
            'amount' => $offer->price,
            'in_stock' => $offer->inStock(),
            'max_qty' => max(1, min(self::MAX_QTY, $offer->quantity)),
            'gtin' => $item->product_item_gtin,
        ];
    }

    /** Facts about the product, from its website content. Empty values are left out. @return list<array{0: string, 1: string|null}> */
    private function details(ProductFamily $family, ProductItem $item): array
    {
        $rows = [
            ['Type', $item->product_item_subtype],
            ['Varietal', $item->product_item_varietal],
            ['Style', $item->product_item_style],
            ['Brand', $family->brand?->brand_name],
            ['Country', $item->product_item_country],
            ['State', $item->product_item_state],
            ['Region', $item->product_item_region],
            ['Age', ProductLabels::age($item->product_item_age_years)],
            ['Alcohol (ABV)', ProductLabels::abv($item->product_item_abv)],
            ['Strength', ProductLabels::strength($item->product_item_thc_mg)],
        ];

        $rows = array_values(array_filter($rows, fn ($row) => $row[1] !== null && $row[1] !== ''));
        $rows[] = ['Size', null]; // filled in by the chosen size

        return $rows;
    }

    /**
     * Up to five other published families for a product row, in stock first.
     *
     * @param  Builder<ProductFamily>  $query
     * @return list<array<string, mixed>>
     */
    private function row(Builder $query, ProductFamily $current): array
    {
        $ids = $query
            ->where('product_family_status', ProductStatus::Published->value)
            ->whereKeyNot($current->getKey())
            ->whereHas('items', fn ($q) => $q->where('product_item_status', ProductStatus::Published->value)
                ->whereHas('posItems', fn ($p) => $p->where('pos_item_is_active', true)))
            ->orderBy('product_family_name')
            ->limit(self::ROW_SIZE * 2)
            ->pluck('product_family_id')
            ->all();

        $cards = collect($this->cards->forFamilies($ids))
            ->sortBy(fn ($card) => $card['state'] === 'sold-out' ? 1 : 0)
            ->take(self::ROW_SIZE)
            ->values();

        return $cards->all();
    }
}
