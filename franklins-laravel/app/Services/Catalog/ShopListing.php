<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Support\Str;

/**
 * Everything the shop listing template needs for one department or category page: headings,
 * breadcrumbs, pills, the category sidebar, the filters with their options and the product page.
 * Page set-up (filters, pills, wording) comes from config/shop.php; everything else from the database.
 */
class ShopListing
{
    public function __construct(private readonly ShopQuery $query) {}

    /** The department with this slug, or null when there is no active one. */
    public function department(string $slug): ?Department
    {
        return Department::where('department_slug', $slug)->where('department_is_active', true)->first();
    }

    /** A top-level category of the department, or null. */
    public function category(Department $department, string $slug): ?Category
    {
        return Category::where('department_id', $department->department_id)
            ->whereNull('parent_category_id')
            ->where('category_slug', $slug)
            ->first();
    }

    /** @return array<string, mixed> view data for frontend.shop.listing */
    public function build(Department $department, ?Category $category, ShopFilters $filters): array
    {
        $settings = config('shop.departments.'.$department->department_slug, config('shop.default_department'));
        $filterNames = $category
            ? ($settings['category_filters'][$category->category_slug] ?? $settings['filters'])
            : $settings['filters'];

        $result = $this->query->listing($department, $category, $filters, $filterNames);

        $title = $category?->category_name ?? $department->department_name;
        $path = '/shop/'.$department->department_slug.($category ? '/'.$category->category_slug : '');
        [$one, $many] = $settings['count_noun'] ?? ['product', 'products'];
        $description = $category?->category_description ?? $department->department_description;
        $metaDescription = $category?->category_meta_description ?? $department->department_meta_description ?? $description;

        return [
            'title' => $title,
            'path' => $path,
            'department' => $department,
            'category' => $category,
            'isCategory' => $category !== null,
            'meta' => [
                'title' => $category?->category_meta_title ?? $department->department_meta_title ?? $title." | Franklin's Wine and Spirits",
                'description' => (string) $metaDescription,
            ],
            'breadcrumbs' => $category
                ? [['label' => $department->department_name, 'url' => '/shop/'.$department->department_slug]]
                : [],
            'count' => number_format($result->total).' '.($result->total === 1 ? $one : $many),
            'pillsTitle' => $settings['pills_title'] ?? 'Shop by type',
            'pills' => $category ? [] : $this->pills($department, $settings['pills'] ?? 'categories', $path),
            'sidebar' => $this->sidebar(),
            'filters' => $this->filters($filterNames, $result->facets),
            'shopFilters' => $filters,
            'products' => $result->products,
            'total' => $result->total,
            'aboutTitle' => 'About our '.Str::lower($title).' selection',
            'aboutText' => $description,
        ];
    }

    /** @return list<array{label: string, url: string, image: string|null}> */
    private function pills(Department $department, array|string $pills, string $path): array
    {
        if ($pills === 'categories') {
            return Category::where('department_id', $department->department_id)
                ->whereNull('parent_category_id')
                ->orderBy('category_sort_order')->orderBy('category_name')
                ->get()
                ->map(fn (Category $c) => [
                    'label' => $c->category_name,
                    'url' => $path.'/'.$c->category_slug,
                    'image' => $c->category_thumbnail && is_file(public_path($c->category_thumbnail)) ? $c->category_thumbnail : null,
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
}
