<?php

namespace App\Services\Admin\Catalog;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends CatalogListing<Category> */
class CategoryListing extends CatalogListing
{
    private const TOP = 'top';

    public function noun(): string
    {
        return 'category';
    }

    public function placeholder(): string
    {
        return 'Category or parent name';
    }

    public function route(): string
    {
        return 'admin.categories.index';
    }

    public function sorts(): array
    {
        return ['' => 'Sort: Menu order', 'name' => 'Sort: Name A to Z', 'name_desc' => 'Sort: Name Z to A', 'products' => 'Sort: Most products', 'newest' => 'Sort: Newest first'];
    }

    protected function defineFilters(): array
    {
        $departments = $this->departments();

        return [
            'status' => CatalogFilter::select('Status', 'All statuses', self::ACTIVE),
            'department' => CatalogFilter::select('Department', 'All departments', $departments),
            'parent' => CatalogFilter::select('Parent category', 'Any parent', [self::TOP => 'Top level only'], $this->categoryGroups($departments, topOnly: true)),
        ];
    }

    protected function query(): Builder
    {
        return Category::query()->select('categories.*')->withCount(['productFamilies', 'children'])
            ->join('departments as d', 'd.department_id', '=', 'categories.department_id')
            ->leftJoin('categories as parent', 'parent.category_id', '=', 'categories.parent_category_id')
            ->addSelect('d.department_name', 'parent.category_name as parent_name');
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $parent = $filters->get('parent');

        $query->when($filters->get('status'), fn (Builder $q, $status) => $q->where('categories.category_is_active', $status === 'active'))
            ->when($filters->get('department'), fn (Builder $q, $id) => $q->where('categories.department_id', $id))
            ->when($parent === self::TOP, fn (Builder $q) => $q->whereNull('categories.parent_category_id'))
            ->when($parent !== '' && $parent !== self::TOP, fn (Builder $q) => $q->where('categories.parent_category_id', $parent));
    }

    /** The menu order is a tree: each category is followed by its subcategories. */
    protected function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'name' => $query->orderBy('categories.category_name'),
            'name_desc' => $query->orderByDesc('categories.category_name'),
            'products' => $query->orderByDesc('product_families_count')->orderBy('categories.category_name'),
            'newest' => $query->orderByDesc('categories.category_created_at'),
            default => $query->orderBy('d.department_sort_order')->orderBy('d.department_name')
                ->orderByRaw('COALESCE(parent.category_sort_order, categories.category_sort_order)')
                ->orderByRaw('COALESCE(parent.category_name, categories.category_name)')
                ->orderByRaw('COALESCE(parent.category_id, categories.category_id)')
                ->orderByRaw('CASE WHEN categories.parent_category_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('categories.category_sort_order')->orderBy('categories.category_name'),
        };
        $query->orderByDesc('categories.category_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $this->words($query, $search, ['categories.category_name', 'parent.category_name']);
    }

    protected function load(Builder $query): void {}

    /** @param  Category  $model */
    protected function row(Model $model): array
    {
        return $this->suggestion($model) + [
            'path' => $model->category_path,
            'department' => $model->department_name,
            'parent' => $model->parent_name,
            'children' => $model->children_count,
            'childrenUrl' => route('admin.categories.index', ['parent' => $model->getKey()]),
            'position' => $model->category_sort_order,
            'products' => $model->product_families_count,
            'productsUrl' => route('admin.products.index', ['category' => $model->getKey()]),
            'added' => $this->date($model->category_created_at),
        ];
    }

    /** @param  Category  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.categories.show', $model),
            'title' => $model->category_name,
            'note' => implode(' › ', array_filter([$model->department_name, $model->parent_name])),
        ] + $this->activeStatus($model->category_is_active);
    }
}
