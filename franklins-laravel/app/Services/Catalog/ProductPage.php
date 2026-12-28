<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Products\ProductImageResolver;
use App\Support\Countries;
use App\Support\ProductLabels;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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

    /** The Details panel's rows, in order. */
    private const DETAIL_LABELS = [
        'Type', 'Varietal', 'Style', 'Origin', 'Brand', 'Brewery', 'Country', 'State', 'Region', 'Age', 'Container',
        'Bottle Size', 'Size', 'Alcohol (ABV)', 'Bitterness (IBU)', 'Strength', 'Pack',
    ];

    public function __construct(
        private readonly ProductCardBuilder $cards,
        private readonly ProductImageResolver $images,
    ) {}

    /** A published family with this slug and at least one size for sale, or null. */
    public function find(string $slug): ?ProductFamily
    {
        $family = $this->cards->load(ProductFamily::query())
            ->where('product_family_slug', $slug)
            ->where('product_family_status', ProductStatus::Published->value)
            ->with('category.parent')
            ->first();
        $family?->items->load('activeTags');

        return $family;
    }

    /**
     * @param  string|null  $askedSize  the ?size= label from the address, if any
     * @return array<string, mixed>|null view data for frontend.products.show; null when nothing is for sale
     */
    public function build(ProductFamily $family, ?string $askedSize = null): ?array
    {
        $sizes = $family->items
            ->map(fn (ProductItem $item) => $this->size($family, $item))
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
        // Only active top-level categories have a page to link to.
        $top = $category?->parent ?? $category;
        $top = $top?->category_is_active ? $top : null;
        $breadcrumbs = array_values(array_filter([
            $department ? ['label' => $department->department_name, 'url' => '/shop/'.$department->department_slug] : null,
            $top ? ['label' => $top->category_name, 'url' => '/shop/'.$department->department_slug.'/'.$top->category_slug] : null,
        ]));

        $brand = $family->brand;
        $brandUrl = $brand && $department
            ? '/shop/'.$department->department_slug.'?'.(new ShopFilters(['brands' => [$brand->brand_name]]))->toQueryString()
            : null;

        $gallery = $this->images->gallery($family, $sizes->pluck('item'));
        // The first image of each size, by its place in the gallery.
        $imageOf = array_flip(array_reverse(array_filter(array_column($gallery, 'item')), true));
        $current = $imageOf[$selected['item_id']] ?? 0;
        $plainDescription = RichText::plain($family->product_family_description);

        return [
            'family' => $family,
            'slug' => $family->product_family_slug,
            'name' => $family->product_family_name,
            'meta' => [
                'title' => $family->product_family_meta_title ?: $family->product_family_name." | Franklin's Wine and Spirits",
                'description' => $family->product_family_meta_description ?: $plainDescription,
            ],
            'breadcrumbs' => $breadcrumbs,
            'brand' => $brand?->brand_name,
            'brandUrl' => $brandUrl,
            'tags' => $this->tags($sizes->pluck('item'), $item),
            'gallery' => $gallery,
            'currentImage' => $current,
            'placeholder' => $this->images->placeholder($department, 'large'),
            'metaLine' => implode(' · ', array_filter([
                $item->product_item_subtype,
                implode(', ', array_filter([$item->product_item_state, Countries::name($item->product_item_country)])),
                $item->product_item_abv !== null ? ProductLabels::abv($item->product_item_abv).' ABV' : null,
            ])),
            'optionLabel' => $sizes->contains(fn ($s) => $s['item']->product_item_volume === null) ? 'Option' : 'Size',
            'sizes' => $sizes->map(fn ($s) => array_diff_key($s, ['item' => 1]) + ['image' => $imageOf[$s['item_id']] ?? 0])->all(),
            'selected' => array_diff_key($selected, ['item' => 1]),
            'description' => RichText::html($family->product_family_description),
            'plainDescription' => $plainDescription,
            'tastingNotes' => $family->product_family_tasting_notes,
            'details' => $this->detailRows($sizes->all(), $selected),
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
            'shopAll' => $top
                ? ['url' => '/shop/'.$department->department_slug.'/'.$top->category_slug, 'label' => 'Shop all '.mb_strtolower($top->category_name)]
                : ($department ? ['url' => '/shop/'.$department->department_slug, 'label' => 'Shop all '.mb_strtolower($department->department_name)] : null),
        ];
    }

    /** One size option, or null when it cannot be sold. */
    private function size(ProductFamily $family, ProductItem $item): ?array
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
            'details' => $this->details($family, $item),
            'tags' => $item->activeTags->modelKeys(),
        ];
    }

    /**
     * The active tags of every size, each once, with its SVG icon and colours. Tags belong to a size, so "shown" says which ones the chosen
     * size has; product.js shows the others when another size is chosen.
     *
     * @param  Collection<int, ProductItem>  $items
     * @return list<array{id: int, name: string, icon: string|null, style: string, shown: bool}>
     */
    private function tags(Collection $items, ProductItem $selected): array
    {
        return $items->flatMap(fn (ProductItem $item) => $item->activeTags)
            ->unique('product_tag_id')
            ->sortBy('product_tag_id')
            ->map(fn (ProductTag $tag) => [
                'id' => $tag->product_tag_id,
                'name' => $tag->product_tag_name,
                'icon' => $tag->iconSvg(),
                'style' => $tag->badgeStyle(),
                'shown' => $selected->activeTags->contains($tag),
            ])
            ->values()
            ->all();
    }

    /**
     * Facts about one size for the Details panel, from its website content: label => value (labels:
     * DETAIL_LABELS). Empty values are left out, never guessed.
     *
     * @return array<string, string>
     */
    private function details(ProductFamily $family, ProductItem $item): array
    {
        $packed = $item->product_item_pack_count > 1;
        // In a pack, the size of one bottle or can; otherwise the item's own size.
        $bottleSize = $packed
            ? ProductLabels::volume($item->product_item_single_volume, $item->product_item_single_volume_unit)
            : ProductLabels::volume($item->product_item_volume, $item->product_item_volume_unit);

        return array_filter([
            'Type' => $item->product_item_subtype,
            'Varietal' => $item->product_item_varietal,
            'Style' => $item->product_item_style,
            'Origin' => $item->product_item_origin,
            'Brand' => $family->brand?->brand_name,
            'Brewery' => $item->product_item_brewery,
            'Country' => Countries::name($item->product_item_country),
            'State' => $item->product_item_state,
            'Region' => $item->product_item_region,
            'Age' => ProductLabels::age($item->product_item_age_years),
            'Container' => $item->product_item_container !== null ? Str::ucfirst($item->product_item_container) : null,
            'Bottle Size' => $bottleSize,
            // Items not sold by volume, e.g. "10 lb bag".
            'Size' => $bottleSize === null && ! $packed ? $item->product_item_pack_note : null,
            'Alcohol (ABV)' => ProductLabels::abv($item->product_item_abv),
            'Bitterness (IBU)' => $item->product_item_ibu !== null ? ProductLabels::number($item->product_item_ibu) : null,
            'Strength' => ProductLabels::strength($item->product_item_thc_mg),
            'Pack' => ProductLabels::pack($item->product_item_pack_count),
        ], fn (?string $value) => $value !== null && trim($value) !== '');
    }

    /**
     * Every row the panel can show for any size, in one fixed order, with the chosen size's value (null
     * when it has none: the row is hidden until a size that has one is chosen).
     *
     * @param  list<array<string, mixed>>  $sizes
     * @param  array<string, mixed>  $selected
     * @return array<string, string|null>
     */
    private function detailRows(array $sizes, array $selected): array
    {
        $rows = [];
        foreach (self::DETAIL_LABELS as $label) {
            if (array_filter($sizes, fn ($size) => isset($size['details'][$label])) !== []) {
                $rows[$label] = $selected['details'][$label] ?? null;
            }
        }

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
