<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductTag;
use App\Support\ProductLabels;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Finds the products for one shop listing page: the filtered, sorted page of product families,
 * the total, and the values (with counts) each filter can offer.
 *
 * Works at item level (one row per product item and BottlePOS record) and groups by family, so a
 * family is listed when at least one of its sizes matches every selected filter. Only items that
 * can be sold are counted: family and item published, and an active BottlePOS record (which always
 * has a price). Price and stock come from BottlePOS only (pos_items); nothing is guessed.
 *
 * Filter counts follow the usual shop rule: each filter's counts apply every other selected filter,
 * so picking "Red" does not hide the other types. Counts are product families, not items.
 */
class ShopQuery
{
    /** Filters that match a text column exactly. */
    private const TEXT_COLUMNS = [
        'subtype' => 'f.product_family_subtype',
        'varietal' => 'f.product_family_varietal',
        'style' => 'f.product_family_origin',
        'country' => 'f.product_family_country',
        'state' => 'f.product_family_state',
        'region' => 'f.product_family_region',
        'brands' => 'b.brand_name',
    ];

    /** Placeholder values that are never offered as filter options. */
    private const IGNORED_VALUES = ['', 'n/a', 'na', 'none', 'unknown'];

    private const VOLUME = 'COALESCE(i.product_item_single_volume, i.product_item_volume)';

    private const VOLUME_UNIT = 'COALESCE(i.product_item_single_volume_unit, i.product_item_volume_unit)';

    /**
     * A bound number. Computed values (COALESCE, CASE) have no column type in SQLite, and PDO sends
     * numbers as text, so the value is cast to compare as a number on SQLite and MySQL alike.
     */
    private const NUMBER = 'CAST(? AS DECIMAL(10,2))';

    public const PRICE = 'CASE WHEN p.pos_item_sale_price IS NOT NULL AND p.pos_item_sale_price < p.pos_item_price THEN p.pos_item_sale_price ELSE p.pos_item_price END';

    public function __construct(private readonly ProductCardBuilder $cards) {}

    /**
     * A department or category page.
     *
     * @param  list<string>  $filterNames  the filters this page shows (config/shop.php)
     */
    public function listing(Department $department, ?Category $category, ShopFilters $filters, array $filterNames): ShopResult
    {
        return $this->listingIn(new ShopScope(
            department: $department,
            categoryIds: $category ? $this->categoryAndDescendants($category) : null,
        ), $filters, $filterNames);
    }

    /**
     * Any listing: department, category, brand, collection or search results.
     *
     * @param  list<string>  $filterNames
     * @param  int|null  $perPage  products per page; shop.per_page when not given
     */
    public function listingIn(ShopScope $scope, ShopFilters $filters, array $filterNames, ?int $perPage = null): ShopResult
    {
        $base = fn () => $this->base($scope);

        $perPage ??= (int) config('shop.per_page', 24);
        $total = (int) $this->applyFilters($base(), $filters)
            ->selectRaw('COUNT(DISTINCT f.product_family_id) AS aggregate')
            ->value('aggregate');

        $ids = $this->pageIds($this->applyFilters($base(), $filters), $filters->sort, $filters->page, $perPage);

        $paginator = new LengthAwarePaginator($this->cards->forFamilies($ids, $scope->onSale), $total, $perPage, $filters->page);

        $facets = [];
        foreach ($filterNames as $name) {
            $facets[$name] = $this->facet($name, $this->applyFilters($base(), $filters, except: $name), $filters);
        }

        return new ShopResult($paginator, $facets, $total);
    }

    /**
     * The first few product families of a scope in the default shop order (in stock first, featured, name),
     * or newest first. For home page rows and search suggestions: two queries plus the card queries.
     *
     * @return list<int>
     */
    public function familyIds(ShopScope $scope, int $limit, string $sort = 'featured'): array
    {
        return $this->pageIds($this->base($scope), $sort, 1, $limit);
    }

    /** Every sellable item row in the scope, before filters. */
    private function base(ShopScope $scope): Builder
    {
        $query = DB::table('product_items as i')
            ->join('product_families as f', 'f.product_family_id', '=', 'i.product_family_id')
            ->join('pos_items as p', function ($join) {
                $join->on('p.product_item_id', '=', 'i.product_item_id')->where('p.pos_item_is_active', true);
            })
            ->leftJoin('brands as b', 'b.brand_id', '=', 'f.brand_id')
            ->when($scope->department !== null, fn (Builder $q) => $q->where('f.department_id', $scope->department->department_id))
            ->when($scope->categoryIds !== null, fn (Builder $q) => $q->whereIn('f.category_id', $scope->categoryIds))
            ->when($scope->brandId !== null, fn (Builder $q) => $q->where('f.brand_id', $scope->brandId))
            ->where('f.product_family_status', ProductStatus::Published->value)
            ->where('i.product_item_status', ProductStatus::Published->value);

        if ($scope->department === null) {
            // Outside a department page, leave out products of departments that are switched off.
            $query->whereExists(fn (Builder $q) => $q->from('departments as d')
                ->whereColumn('d.department_id', 'f.department_id')
                ->where('d.department_is_active', true));
        }

        if ($scope->tag !== null) {
            // A collection: families with at least one item carrying the (active) tag.
            $query->whereExists(fn (Builder $q) => $this->tagged($q, $scope->tag)
                ->join('product_items as i2', 'i2.product_item_id', '=', 'tm2.product_item_id')
                ->whereColumn('i2.product_family_id', 'f.product_family_id'));
        }

        if ($scope->search !== null) {
            $this->applySearch($query, $scope->search);
        }

        if ($scope->onSale) {
            // On sale: BottlePOS supplies a sale price below the regular price (the same test as the sale badge).
            $query->whereNotNull('p.pos_item_sale_price')->whereColumn('p.pos_item_sale_price', '<', 'p.pos_item_price');
        }

        if ($scope->inStock) {
            // Stock counts across all of the size's active BottlePOS records, as in ItemOffer.
            $query->whereExists(fn (Builder $q) => $q->from('pos_items as ps')
                ->whereColumn('ps.product_item_id', 'i.product_item_id')
                ->where('ps.pos_item_is_active', true)
                ->where('ps.pos_item_qty_on_hand', '>', 0));
        }

        return $query;
    }

    /** The tag links of one active tag, for an "exists" check. */
    private function tagged(Builder $query, string $key): Builder
    {
        return $query->from('product_tag_map as tm2')
            ->join('product_tags as t2', 't2.product_tag_id', '=', 'tm2.product_tag_id')
            ->where('t2.product_tag_key', $key)
            ->where('t2.product_tag_is_active', true);
    }

    /**
     * Every word must appear in the product name, the brand or the category name. A barcode (8 to 14 digits)
     * also finds the item with that GTIN, leading zeros kept.
     */
    private function applySearch(Builder $query, string $search): void
    {
        $words = SearchTerms::words($search);
        $gtin = SearchTerms::gtin($search);

        $query->where(function (Builder $outer) use ($words, $gtin) {
            if ($words !== []) {
                $outer->orWhere(function (Builder $all) use ($words) {
                    foreach ($words as $word) {
                        $like = SearchTerms::contains($word);
                        $escape = " ESCAPE '".SearchTerms::LIKE_ESCAPE."'";
                        $all->where(function (Builder $any) use ($like, $escape) {
                            $any->whereRaw('f.product_family_name LIKE ?'.$escape, [$like])
                                ->orWhereRaw('b.brand_name LIKE ?'.$escape, [$like])
                                ->orWhereExists(fn (Builder $c) => $c->from('categories as c')
                                    ->whereColumn('c.category_id', 'f.category_id')
                                    ->whereRaw('c.category_name LIKE ?'.$escape, [$like]));
                        });
                    }
                });
            }
            if ($gtin !== []) {
                $outer->orWhereIn('i.product_item_gtin', $gtin);
            }
            if ($words === [] && $gtin === []) {
                $outer->whereRaw('1 = 0');
            }
        });
    }

    private function applyFilters(Builder $query, ShopFilters $filters, ?string $except = null): Builder
    {
        foreach (self::TEXT_COLUMNS as $name => $column) {
            if ($name !== $except && $filters->has($name)) {
                $query->whereIn($column, $filters->get($name));
            }
        }

        if ($except !== 'size' && $sizes = array_merge(...array_map(ProductLabels::volumeForms(...), $filters->get('size')))) {
            $query->where(function (Builder $q) use ($sizes) {
                foreach ($sizes as [$volume, $unit]) {
                    $q->orWhere(fn (Builder $w) => $w->whereRaw(self::VOLUME.' = '.self::NUMBER, [$volume])->whereRaw(self::VOLUME_UNIT.' = ?', [$unit]));
                }
            });
        }

        $numeric = [
            'pack' => ['i.product_item_pack_count', ProductLabels::parsePack(...)],
            'content' => ['f.product_family_abv', ProductLabels::parseAbv(...)],
            'strength' => ['f.product_family_thc_mg', ProductLabels::parseStrength(...)],
            'age' => ['f.product_family_age_years', ProductLabels::parseAge(...)],
        ];
        foreach ($numeric as $name => [$column, $parse]) {
            if ($name !== $except && $values = $this->parsed($filters->get($name), $parse)) {
                $query->whereIn($column, $values);
            }
        }

        if ($except !== 'price_range' && $ranges = $this->priceRanges($filters->get('price_range'))) {
            $query->where(function (Builder $q) use ($ranges) {
                foreach ($ranges as [$min, $max]) {
                    $q->orWhere(function (Builder $w) use ($min, $max) {
                        $w->whereRaw('('.self::PRICE.') >= '.self::NUMBER, [$min]);
                        if ($max !== null) {
                            $w->whereRaw('('.self::PRICE.') < '.self::NUMBER, [$max]);
                        }
                    });
                }
            });
        }

        if ($except !== 'tag' && $filters->tag !== null) {
            // The size itself must carry the tag, as with every other filter.
            $query->whereExists(fn (Builder $q) => $this->tagged($q, $filters->tag)
                ->whereColumn('tm2.product_item_id', 'i.product_item_id'));
        }

        // The Min and Max fields stay applied everywhere, including the price range counts.
        if ($filters->minPrice !== null) {
            $query->whereRaw('('.self::PRICE.') >= '.self::NUMBER, [$filters->minPrice]);
        }
        if ($filters->maxPrice !== null) {
            $query->whereRaw('('.self::PRICE.') <= '.self::NUMBER, [$filters->maxPrice]);
        }

        return $query;
    }

    /** @return list<int> family ids for this page, in display order */
    private function pageIds(Builder $query, string $sort, int $page, int $perPage): array
    {
        $featured = 'CASE WHEN EXISTS (SELECT 1 FROM product_tag_map tm JOIN product_tags t ON t.product_tag_id = tm.product_tag_id'
            ." WHERE tm.product_item_id = i.product_item_id AND t.product_tag_key = 'featured' AND t.product_tag_is_active = ?) THEN 1 ELSE 0 END";

        $query->select('f.product_family_id')
            ->selectRaw('MIN('.self::PRICE.') AS min_price')
            ->selectRaw('MAX(CASE WHEN p.pos_item_qty_on_hand > 0 THEN 1 ELSE 0 END) AS in_stock')
            ->selectRaw("MAX({$featured}) AS featured", [true])
            ->groupBy('f.product_family_id', 'f.product_family_name', 'f.product_family_created_at')
            // Sold-out products stay listed but come last (D047).
            ->orderByDesc('in_stock');

        match ($sort) {
            'price-asc' => $query->orderBy('min_price'),
            'price-desc' => $query->orderByDesc('min_price'),
            'name-asc' => $query->orderBy('f.product_family_name'),
            'name-desc' => $query->orderByDesc('f.product_family_name'),
            'newest' => $query->orderByDesc('f.product_family_created_at'),
            default => $query->orderByDesc('featured')->orderBy('f.product_family_name'),
        };

        return $query->orderBy('f.product_family_id')
            ->forPage($page, $perPage)
            ->pluck('product_family_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The options for one filter: [label, count, selected], in a sensible order. Options with no
     * products are hidden unless the shopper has selected them (so they can still be cleared).
     *
     * @return list<array{0: string, 1: int, 2: bool, 3?: string}>
     */
    private function facet(string $name, Builder $query, ShopFilters $filters): array
    {
        if ($name === 'tag') {
            return $this->tagOptions($query, $filters->tag);
        }

        $counts = match (true) {
            isset(self::TEXT_COLUMNS[$name]) => $this->textCounts($query, self::TEXT_COLUMNS[$name]),
            $name === 'size' => $this->sizeCounts($query),
            $name === 'pack' => $this->numberCounts($query, 'i.product_item_pack_count', ProductLabels::pack(...)),
            $name === 'content' => $this->numberCounts($query, 'f.product_family_abv', ProductLabels::abv(...)),
            $name === 'strength' => $this->numberCounts($query, 'f.product_family_thc_mg', ProductLabels::strength(...)),
            $name === 'age' => $this->numberCounts($query, 'f.product_family_age_years', ProductLabels::age(...)),
            $name === 'price_range' => $this->priceCounts($query),
            default => [],
        };

        foreach ($filters->get($name) as $selected) {
            $counts[$selected] ??= 0;
        }

        $options = [];
        foreach ($counts as $label => $count) {
            $options[] = [(string) $label, (int) $count, $filters->isSelected($name, (string) $label)];
        }

        return $options;
    }

    /**
     * The active tags on these products, by name: [key, count, selected, name].
     *
     * @return list<array{0: string, 1: int, 2: bool, 3: string}>
     */
    private function tagOptions(Builder $query, ?string $selected): array
    {
        $options = $query->join('product_tag_map as tm', 'tm.product_item_id', '=', 'i.product_item_id')
            ->join('product_tags as t', 't.product_tag_id', '=', 'tm.product_tag_id')
            ->where('t.product_tag_is_active', true)
            ->select('t.product_tag_key', 't.product_tag_name')
            ->selectRaw('COUNT(DISTINCT f.product_family_id) AS n')
            ->groupBy('t.product_tag_key', 't.product_tag_name')
            ->get()
            ->map(fn ($row) => [(string) $row->product_tag_key, (int) $row->n, $row->product_tag_key === $selected, (string) $row->product_tag_name]);

        // Keep the selected tag in the list when the other filters leave nothing with it.
        if ($selected !== null && ! $options->contains(fn (array $option) => $option[2])) {
            $name = ProductTag::active()->where('product_tag_key', $selected)->value('product_tag_name');
            if ($name !== null) {
                $options->push([$selected, 0, true, (string) $name]);
            }
        }

        return $options->sortBy(fn (array $option) => mb_strtolower($option[3]))->values()->all();
    }

    /** @return array<string, int> */
    private function textCounts(Builder $query, string $column): array
    {
        return $query->select($column.' as label')
            ->selectRaw('COUNT(DISTINCT f.product_family_id) AS n')
            ->whereNotNull($column)
            ->whereRaw('LOWER(TRIM('.$column.')) NOT IN ('.implode(',', array_fill(0, count(self::IGNORED_VALUES), '?')).')', self::IGNORED_VALUES)
            ->groupBy($column)
            ->orderBy($column)
            ->pluck('n', 'label')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /** @return array<string, int> sizes ordered from smallest to largest */
    private function sizeCounts(Builder $query): array
    {
        $rows = $query->selectRaw(self::VOLUME.' AS v, '.self::VOLUME_UNIT.' AS u, COUNT(DISTINCT f.product_family_id) AS n')
            ->whereRaw(self::VOLUME.' IS NOT NULL')
            ->whereRaw(self::VOLUME_UNIT.' IS NOT NULL')
            ->groupByRaw(self::VOLUME.', '.self::VOLUME_UNIT)
            ->get();

        $millilitres = ['ml' => 1, 'l' => 1000, 'oz' => 29.5735];
        $rows = $rows->sortBy(fn ($row) => (float) $row->v * ($millilitres[$row->u] ?? 1));

        $counts = [];
        foreach ($rows as $row) {
            if ($label = ProductLabels::volume($row->v, $row->u)) {
                $counts[$label] = ($counts[$label] ?? 0) + (int) $row->n;
            }
        }

        return $counts;
    }

    /** @return array<string, int> */
    private function numberCounts(Builder $query, string $column, callable $label): array
    {
        $rows = $query->select($column.' as v')
            ->selectRaw('COUNT(DISTINCT f.product_family_id) AS n')
            ->whereNotNull($column)
            ->groupBy($column)
            ->orderBy($column)
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            if ($text = $label($row->v)) {
                $counts[$text] = ($counts[$text] ?? 0) + (int) $row->n;
            }
        }

        return $counts;
    }

    /** One query for every price range: each column counts the families with a size in that range. */
    private function priceCounts(Builder $query): array
    {
        $ranges = config('shop.price_ranges', []);
        $bindings = [];
        $columns = [];
        $index = 0;
        foreach ($ranges as [$min, $max]) {
            $condition = '('.self::PRICE.') >= '.self::NUMBER.($max !== null ? ' AND ('.self::PRICE.') < '.self::NUMBER : '');
            $columns[] = "COUNT(DISTINCT CASE WHEN {$condition} THEN f.product_family_id END) AS r{$index}";
            array_push($bindings, ...array_filter([$min, $max], fn ($v) => $v !== null));
            $index++;
        }

        if ($columns === []) {
            return [];
        }

        $row = (array) $query->selectRaw(implode(', ', $columns), $bindings)->first();

        $counts = [];
        $index = 0;
        foreach (array_keys($ranges) as $label) {
            $counts[$label] = (int) ($row["r{$index}"] ?? 0);
            $index++;
        }

        return $counts;
    }

    /** @return list<array{0: float|int, 1: float|int|null}> the selected price ranges */
    private function priceRanges(array $labels): array
    {
        $ranges = config('shop.price_ranges', []);

        return array_values(array_filter(array_map(fn ($label) => $ranges[$label] ?? null, $labels)));
    }

    /** Values the parser understands; anything else is ignored. */
    private function parsed(array $labels, callable $parse): array
    {
        return array_values(array_filter(array_map($parse, $labels), fn ($v) => $v !== null));
    }

    /** @return list<int> the category and every category below it */
    private function categoryAndDescendants(Category $category): array
    {
        $children = Category::where('department_id', $category->department_id)
            ->pluck('parent_category_id', 'category_id');

        $ids = [$category->category_id];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($children as $id => $parent) {
                if ((int) $parent === (int) $ids[$i] && ! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }
}
