<?php

namespace App\Services\Admin\Catalog;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Admin\OrderText;
use App\Services\Catalog\ItemOffer;
use App\Services\Catalog\SearchTerms;
use App\Services\Catalog\ShopQuery;
use App\Services\Products\ProductImageResolver;
use App\Support\ProductLabels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Products (product families) with the price and stock of their sizes. Price and stock come from active BottlePOS records.
 *
 * @extends CatalogListing<ProductFamily>
 */
class ProductListing extends CatalogListing
{
    private const NO_CATEGORY = 'none';

    public function __construct(OrderText $text, private readonly ProductImageResolver $images)
    {
        parent::__construct($text);
    }

    public function noun(): string
    {
        return 'product';
    }

    public function placeholder(): string
    {
        return 'Name, brand, barcode or POS ID';
    }

    public function route(): string
    {
        return 'admin.products.index';
    }

    public function sorts(): array
    {
        return [
            '' => 'Sort: Newest first', 'oldest' => 'Sort: Oldest first', 'name' => 'Sort: Name A to Z', 'name_desc' => 'Sort: Name Z to A',
            'price' => 'Sort: Price low to high', 'price_desc' => 'Sort: Price high to low', 'stock' => 'Sort: Least stock first',
        ];
    }

    protected function defineFilters(): array
    {
        $departments = $this->departments();

        return [
            'status' => CatalogFilter::select('Status', 'All statuses', ProductStatus::choices()),
            'department' => CatalogFilter::select('Department', 'All departments', $departments),
            'category' => CatalogFilter::select('Category', 'All categories', [self::NO_CATEGORY => 'No category'], $this->categoryGroups($departments)),
            'tag' => CatalogFilter::select('Tag', 'All tags', ProductTag::query()->orderBy('product_tag_name')->get()
                ->mapWithKeys(fn (ProductTag $tag) => [$tag->getKey() => $tag->product_tag_name.($tag->product_tag_is_active ? '' : ' (inactive)')])->all()),
            'stock' => CatalogFilter::select('Stock', 'Any stock', [
                'in' => 'In stock', 'some_out' => 'A size is out of stock', 'out' => 'All sizes out of stock', 'none' => 'Not in BottlePOS',
            ]),
            'image' => CatalogFilter::select('Images', 'With or without image', ['missing' => 'Image missing']),
            'min_price' => CatalogFilter::money('Lowest price'),
            'max_price' => CatalogFilter::money('Highest price'),
        ];
    }

    protected function query(): Builder
    {
        return ProductFamily::query()->select('product_families.*');
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $category = $filters->get('category');

        $query->when($filters->get('status'), fn (Builder $q, $status) => $q->where('product_family_status', $status))
            ->when($filters->get('department'), fn (Builder $q, $id) => $q->where('department_id', $id))
            ->when($category === self::NO_CATEGORY, fn (Builder $q) => $q->whereNull('category_id'))
            // With its subcategories, as on the website.
            ->when($category !== '' && $category !== self::NO_CATEGORY, fn (Builder $q) => $q->whereIn('category_id', DB::table('categories')
                ->where('category_id', $category)->orWhere('parent_category_id', $category)->select('category_id')))
            ->when($filters->get('tag'), fn (Builder $q, $id) => $q->whereHas('items.tags', fn (Builder $tag) => $tag->where('product_tags.product_tag_id', $id)))
            ->when($filters->get('image') === 'missing', fn (Builder $q) => $q->withoutImages());

        $sellable = fn (Builder $pos) => $pos->where('pos_item_is_active', true);
        $inStock = fn (Builder $pos) => $sellable($pos)->where('pos_item_qty_on_hand', '>', 0);
        match ($filters->get('stock')) {
            'in' => $query->whereHas('items.posItems', $inStock),
            'some_out' => $query->whereHas('items', fn (Builder $item) => $item->whereHas('posItems', $sellable)->whereDoesntHave('posItems', $inStock)),
            'out' => $query->whereHas('items.posItems', $sellable)->whereDoesntHave('items.posItems', $inStock),
            'none' => $query->whereDoesntHave('items.posItems', $sellable),
            default => null,
        };

        // One size must be within both limits.
        $min = $filters->get('min_price');
        $max = $filters->get('max_price');
        if ($min !== '' || $max !== '') {
            $query->whereExists(fn (QueryBuilder $q) => $this->offers($q)
                ->when($min !== '', fn (QueryBuilder $w) => $w->whereRaw('('.ShopQuery::PRICE.') >= CAST(? AS DECIMAL(10,2))', [$min]))
                ->when($max !== '', fn (QueryBuilder $w) => $w->whereRaw('('.ShopQuery::PRICE.') <= CAST(? AS DECIMAL(10,2))', [$max])));
        }
    }

    protected function order(Builder $query, string $sort): void
    {
        if (in_array($sort, ['price', 'price_desc', 'stock'], true)) {
            $amount = $sort === 'stock' ? 'SUM(CASE WHEN p.pos_item_qty_on_hand > 0 THEN p.pos_item_qty_on_hand ELSE 0 END)' : 'MIN('.ShopQuery::PRICE.')';
            // Products without a BottlePOS record come last in either direction.
            $query->selectSub(fn (QueryBuilder $q) => $this->offers($q)->selectRaw($amount), 'sort_amount')
                ->orderByRaw('CASE WHEN sort_amount IS NULL THEN 1 ELSE 0 END')
                ->orderBy('sort_amount', $sort === 'price_desc' ? 'desc' : 'asc');
        }
        match ($sort) {
            'name' => $query->orderBy('product_family_name'),
            'name_desc' => $query->orderByDesc('product_family_name'),
            'oldest' => $query->orderBy('product_family_created_at')->orderBy('product_family_id'),
            default => $query->orderByDesc('product_family_created_at'),
        };
        $query->orderByDesc('product_family_id');
    }

    /** The active BottlePOS records of the product in the outer query. */
    private function offers(QueryBuilder $query): QueryBuilder
    {
        return $query->from('product_items as i')
            ->join('pos_items as p', 'p.product_item_id', '=', 'i.product_item_id')
            ->whereColumn('i.product_family_id', 'product_families.product_family_id')
            ->where('p.pos_item_is_active', true);
    }

    protected function search(Builder $query, string $search): void
    {
        $gtin = SearchTerms::gtin($search);

        $query->where(function (Builder $q) use ($search) {
            foreach (SearchTerms::words($search) as $word) {
                $q->where(fn (Builder $any) => $any
                    ->where(fn (Builder $name) => $this->words($name, $word, ['product_family_name']))
                    ->orWhereHas('brand', fn (Builder $brand) => $this->words($brand, $word, ['brand_name'])));
            }
        })
            ->orWhereHas('items.posItems', fn (Builder $pos) => $pos->where('pos_item_bottlepos_id', $search))
            ->when($gtin !== [], fn (Builder $q) => $q->orWhereHas('items', fn (Builder $item) => $item
                ->whereIn('product_item_gtin', $gtin)
                ->orWhereHas('barcodes', fn (Builder $code) => $code->whereIn('product_barcode_gtin14', $gtin)->orWhereIn('product_barcode_code_raw', $gtin))));
    }

    protected function load(Builder $query): void
    {
        $query->with(['brand', 'category', 'items.posItems', 'items.tags.media', ...ProductImageResolver::RELATIONS]);
    }

    /** @param  ProductFamily  $model */
    protected function row(Model $model): array
    {
        $offers = $model->items->map(fn (ProductItem $item) => ItemOffer::for($item))->filter();
        $low = $offers->min('price');
        $high = $offers->max('price');
        $stock = $offers->sum('quantity');

        return $this->suggestion($model) + [
            'id' => $model->getKey(),
            'image' => $this->images->url($model, 'thumb'),
            'brand' => $model->brand?->brand_name,
            'sizes' => $model->items->count(),
            'department' => $model->department->department_name,
            'category' => $model->category?->category_name,
            'price' => match (true) {
                $offers->isEmpty() => '—',
                $low === $high => ProductLabels::money($low),
                default => ProductLabels::money($low).' – '.ProductLabels::money($high),
            },
            'onSale' => $offers->contains(fn (ItemOffer $offer) => $offer->onSale()),
            'stock' => match (true) {
                $offers->isEmpty() => ['text' => 'Not in BottlePOS', 'css' => 'due'],
                $stock === 0 => ['text' => 'Out of stock', 'css' => 'refunded'],
                default => ['text' => number_format($stock).' in stock', 'css' => 'paid'],
            },
            'sizesOut' => $stock > 0 ? $offers->reject(fn (ItemOffer $offer) => $offer->inStock())->count() : 0,
            'tags' => $model->items->flatMap->tags->unique('product_tag_id')->sortBy('product_tag_name')->values(),
            'added' => $this->date($model->product_family_created_at),
        ];
    }

    /** @param  ProductFamily  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.products.show', $model),
            'title' => $model->product_family_name,
            'note' => implode(' · ', array_filter([$model->brand?->brand_name, $model->items->count().' '.Str::plural('size', $model->items->count())])),
            'status' => $model->product_family_status->label(),
            'css' => $model->product_family_status->css(),
        ];
    }

    protected function suggestionRelations(): array
    {
        return ['brand', 'items'];
    }
}
