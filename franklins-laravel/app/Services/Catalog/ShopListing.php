<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Media;
use App\Models\ProductTag;
use App\Support\Countries;
use App\Support\MediaUrl;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Everything the shop listing template needs for one department or category page: headings,
 * breadcrumbs, pills, the category sidebar, the filters with their options and the product page.
 * Page set-up (filters, pills, wording) comes from config/shop.php; everything else from the database.
 */
class ShopListing
{
    public function __construct(private readonly ShopQuery $query) {}

    /** The active department with this slug, or that started with it; null when there is none. */
    public function department(string $slug): ?Department
    {
        return $this->bySlugOrKey(Department::where('department_is_active', true), 'department', $slug);
    }

    /** An active top-level category of the department, or null. */
    public function category(Department $department, string $slug): ?Category
    {
        return $this->bySlugOrKey(Category::where('department_id', $department->department_id)->whereNull('parent_category_id')->active(), 'category', $slug);
    }

    /** By today's slug, or by the one it started with (its key), so old links still lead somewhere. */
    private function bySlugOrKey(Builder $query, string $prefix, string $slug): Department|Category|null
    {
        return (clone $query)->where("{$prefix}_slug", $slug)->first() ?? $query->where("{$prefix}_key", $slug)->first();
    }

    /** @return array{url: string, srcset: string|null, width: int, height: int}|null */
    private function banner(?Media $media): ?array
    {
        if ($media === null) {
            return null;
        }
        $width = (int) $media->getCustomProperty('width');
        $url = MediaUrl::of($media, 'banner');
        $large = $media->versions()['large']['w'] ?? null;

        return [
            'url' => $url,
            'srcset' => $large !== null && $width > $large ? MediaUrl::of($media, 'large')." {$large}w, {$url} ".min($width, $media->versions()['banner']['w'] ?? $width).'w' : null,
            'width' => $width,
            'height' => (int) $media->getCustomProperty('height'),
        ];
    }

    /** @return array<string, mixed> view data for frontend.shop.listing */
    public function build(Department $department, ?Category $category, ShopFilters $filters): array
    {
        $filters = $this->withKnownTag($filters);
        $settings = config('shop.departments.'.$department->department_key, config('shop.default_department'));
        $filterNames = $category
            ? ($settings['category_filters'][$category->category_key] ?? $settings['filters'])
            : $settings['filters'];

        $result = $this->query->listing($department, $category, $filters, [...$filterNames, 'tag']);

        $title = $category?->category_name ?? $department->department_name;
        $path = '/shop/'.$department->department_slug.($category ? '/'.$category->category_slug : '');
        $description = $category?->category_description ?? $department->department_description;
        $metaDescription = $category?->category_meta_description ?? $department->department_meta_description ?? $description;

        return $this->page($result, $filters, $filterNames, [
            'title' => $title,
            'path' => $path,
            'department' => $department,
            'category' => $category,
            'isCategory' => $category !== null,
            'meta' => [
                'title' => $category?->category_meta_title ?? $department->department_meta_title ?? $title." | Franklin's Wine and Spirits",
                'description' => Str::limit(RichText::plain($metaDescription), 500),
            ],
            'breadcrumbs' => $category
                ? [['label' => $department->department_name, 'url' => '/shop/'.$department->department_slug]]
                : [],
            'countNoun' => $settings['count_noun'] ?? ['product', 'products'],
            'pillsTitle' => $settings['pills_title'] ?? 'Shop by type',
            'pills' => $category ? [] : $this->pills($department, $settings['pills'] ?? 'categories', $path),
            'aboutTitle' => 'About our '.Str::lower($title).' selection',
            'aboutText' => RichText::html($description),
            // Only one that staff uploaded: the pages keep their look until then.
            'banner' => $this->banner(($category ?? $department)->getFirstMedia('banner')),
            'shareImage' => $category?->imageUrlFor('banner', 'share') ?? $department->imageUrlFor('og_image', 'share'),
        ]);
    }

    /** The collection or header page settings for this slug (config/shop.php "collections" and "pages"), or null. */
    public function collection(string $slug): ?array
    {
        $collection = config('shop.collections.'.$slug) ?? config('shop.pages.'.$slug);

        return is_array($collection) ? $collection + ['slug' => $slug, 'path' => '/collections/'.$slug] : null;
    }

    /**
     * A collection: the products carrying its tag (D052), or the products on sale (/on-sale), from every
     * department. New Arrivals lists the newest first unless the shopper picks another order.
     */
    public function buildCollection(array $collection, ShopFilters $filters): array
    {
        $filters = $this->withKnownTag($filters);
        $names = config('shop.mixed_filters');
        $scope = new ShopScope(tag: $collection['tag'] ?? null, onSale: (bool) ($collection['on_sale'] ?? false));
        $result = $this->query->listingIn($scope, $filters, [...$names, 'tag']);

        return $this->page($result, $filters, $names, [
            'title' => $collection['title'],
            'path' => $collection['path'],
            'meta' => [
                'title' => $collection['title']." | Franklin's Wine and Spirits",
                'description' => $collection['description'],
            ],
            'resultsHeading' => $collection['title'].' products',
            'emptyText' => ($collection['on_sale'] ?? false)
                ? 'There are no products on sale right now. Check back soon.'
                : 'There are no '.Str::lower($collection['title']).' products right now.',
        ]);
    }

    /** /shop: every published product of every active department, with the departments as pills. */
    public function buildAll(ShopFilters $filters): array
    {
        $filters = $this->withKnownTag($filters);
        $names = config('shop.mixed_filters');
        $result = $this->query->listingIn(new ShopScope, $filters, [...$names, 'tag']);
        $page = config('shop.all');

        return $this->page($result, $filters, $names, [
            'title' => $page['title'],
            'path' => '/shop',
            'meta' => [
                'title' => $page['title']." | Franklin's Wine and Spirits",
                'description' => $page['description'],
            ],
            'pillsTitle' => 'Shop by department',
            'pills' => Department::where('department_is_active', true)
                ->orderBy('department_sort_order')->orderBy('department_name')
                ->get()
                ->map(fn (Department $d) => ['label' => $d->department_name, 'url' => '/shop/'.$d->department_slug, 'image' => null])
                ->all(),
            'resultsHeading' => 'All products',
            'emptyText' => 'There are no products on the website right now.',
        ]);
    }

    /** The active brand with this slug, or null. */
    public function brand(string $slug): ?Brand
    {
        return Brand::active()->where('brand_slug', $slug)->first();
    }

    /** /brands/{slug}: every product of the brand. */
    public function buildBrand(Brand $brand, ShopFilters $filters): array
    {
        $filters = $this->withKnownTag($filters);
        $names = array_values(array_diff(config('shop.mixed_filters'), ['brands']));
        $result = $this->query->listingIn(new ShopScope(brandId: $brand->brand_id), $filters, [...$names, 'tag']);

        return $this->page($result, $filters, $names, [
            'title' => $brand->brand_name,
            'path' => '/brands/'.$brand->brand_slug,
            'meta' => [
                'title' => $brand->brand_meta_title ?? $brand->brand_name." | Franklin's Wine and Spirits",
                'description' => (string) ($brand->brand_meta_description ?? $brand->brand_short_description ?? 'Shop '.$brand->brand_name.' at Franklin\'s Wine and Spirits in Lebanon, TN.'),
            ],
            'resultsHeading' => $brand->brand_name.' products',
            'emptyText' => 'There are no '.$brand->brand_name.' products on the website right now.',
            'aboutTitle' => 'About '.$brand->brand_name,
            'aboutText' => RichText::html($brand->brand_description ?? $brand->brand_short_description),
        ]);
    }

    /** /search?q=: products matching the words (name, brand, category) or a barcode. */
    public function buildSearch(ShopFilters $filters): array
    {
        $filters = $this->withKnownTag($filters);
        $names = config('shop.mixed_filters');
        $term = $filters->search;
        $result = $this->query->listingIn(new ShopScope(search: $term ?? ''), $filters, [...$names, 'tag']);
        $title = $term !== null ? 'Results for “'.$term.'”' : 'Search';

        return $this->page($result, $filters, $names, [
            'title' => $title,
            'path' => '/search',
            'meta' => [
                'title' => $title." | Franklin's Wine and Spirits",
                'description' => "Search wine, spirits, beer and more at Franklin's Wine and Spirits.",
            ],
            'noindex' => true,
            'resultsHeading' => 'Search results',
            'emptyText' => $term !== null
                ? 'No products match “'.$term.'”. Check the spelling, try fewer words, or browse the departments.'
                : 'Type at least '.SearchTerms::MIN_LENGTH.' letters to search.',
        ]);
    }

    /** A tag that is unknown or switched off is ignored, like an unknown sort: the page then shows all tags. */
    private function withKnownTag(ShopFilters $filters): ShopFilters
    {
        return $filters->tag === null || ProductTag::active()->where('product_tag_key', $filters->tag)->exists()
            ? $filters
            : $filters->withoutTag();
    }

    /** Shared view data for every listing page. */
    private function page(ShopResult $result, ShopFilters $filters, array $filterNames, array $page): array
    {
        [$one, $many] = $page['countNoun'] ?? ['product', 'products'];
        unset($page['countNoun']);

        return $page + [
            'department' => null,
            'category' => null,
            'isCategory' => false,
            'breadcrumbs' => [],
            'count' => number_format($result->total).' '.($result->total === 1 ? $one : $many),
            'pillsTitle' => 'Shop by type',
            'pills' => [],
            'sidebar' => $this->sidebar(),
            'filters' => $this->filters($filterNames, $result->facets),
            'tags' => $result->facets['tag'],
            'shopFilters' => $filters,
            'products' => $result->products,
            'total' => $result->total,
            'aboutTitle' => null,
            'aboutText' => null,
            'banner' => null,
            'shareImage' => null,
        ];
    }

    /** @return list<array{label: string, url: string, image: string|null}> */
    private function pills(Department $department, array|string $pills, string $path): array
    {
        if ($pills === 'categories') {
            return Category::where('department_id', $department->department_id)
                ->whereNull('parent_category_id')
                ->active()
                ->with('media')
                ->orderBy('category_sort_order')->orderBy('category_name')
                ->get()
                ->map(fn (Category $c) => [
                    'label' => $c->category_name,
                    'url' => $path.'/'.$c->category_slug,
                    'image' => $c->imageUrlFor('thumbnail', 'thumb'),
                ])->all();
        }

        return array_map(fn (array $pill) => [
            'label' => $pill['label'],
            'url' => $path.'?'.(new ShopFilters(array_map(fn ($v) => (array) $v, $pill['query'])))->toQueryString(),
            'image' => $pill['image'],
        ], $pills);
    }

    /** Departments with their top-level categories, for the sidebar. Two queries. */
    private function sidebar(): array
    {
        $departments = Department::where('department_is_active', true)
            ->orderBy('department_sort_order')->orderBy('department_name')
            ->get();
        $categories = Category::whereNull('parent_category_id')
            ->active()
            ->orderBy('category_sort_order')->orderBy('category_name')
            ->get()->groupBy('department_id');

        return $departments->map(fn (Department $d) => [
            'key' => $d->department_slug,
            'label' => $d->department_name,
            'url' => '/shop/'.$d->department_slug,
            'children' => ($categories[$d->department_id] ?? collect())->map(fn (Category $c) => [
                'key' => $d->department_slug.'/'.$c->category_slug,
                'label' => $c->category_name,
                'url' => '/shop/'.$d->department_slug.'/'.$c->category_slug,
            ])->values()->all(),
        ])->all();
    }

    /**
     * The filters to show, with their options. A filter with nothing to offer is left out.
     *
     * @return list<array<string, mixed>>
     */
    private function filters(array $names, array $facets): array
    {
        $defined = config('shop.filters');
        $filters = [];

        foreach ($names as $name) {
            $options = $facets[$name] ?? [];
            $visible = array_values(array_filter($options, fn ($o) => $o[1] > 0 || $o[2]));
            if ($name === 'country') {
                $visible = $this->countryNames($visible);
            }
            $isPrice = (bool) ($defined[$name]['price'] ?? false);

            if ($visible === [] && ! $isPrice) {
                continue;
            }

            $filters[] = [
                'param' => $name,
                'name' => $defined[$name]['name'] ?? Str::headline($name),
                'open' => (bool) ($defined[$name]['open'] ?? false) || collect($visible)->contains(fn ($o) => $o[2]),
                'search' => (bool) ($defined[$name]['search'] ?? false),
                'price' => $isPrice,
                'options' => $visible,
            ];
        }

        return $filters;
    }

    /**
     * Countries are stored as codes ("US"). Show the full name and sort by it; the checkbox value stays the
     * code, so filtering and the URL are unchanged.
     *
     * @param  list<array{0: string, 1: int, 2: bool}>  $options
     * @return list<array{0: string, 1: int, 2: bool, 3: string}>
     */
    private function countryNames(array $options): array
    {
        $options = array_map(fn ($o) => [$o[0], $o[1], $o[2], Countries::name($o[0])], $options);
        usort($options, fn ($a, $b) => strcasecmp($a[3], $b[3]));

        return $options;
    }
}
