<?php

namespace App\Services\Admin\Catalog;

use App\Models\Department;
use App\Services\Admin\OrderText;
use App\Services\Orders\TaxCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends CatalogListing<Department> */
class DepartmentListing extends CatalogListing
{
    public function __construct(OrderText $text, private readonly TaxCalculator $tax)
    {
        parent::__construct($text);
    }

    public function noun(): string
    {
        return 'department';
    }

    public function placeholder(): string
    {
        return 'Department name';
    }

    public function route(): string
    {
        return 'admin.departments.index';
    }

    public function sorts(): array
    {
        return ['' => 'Sort: Menu order', 'name' => 'Sort: Name A to Z', 'name_desc' => 'Sort: Name Z to A', 'products' => 'Sort: Most products', 'newest' => 'Sort: Newest first'];
    }

    protected function defineFilters(): array
    {
        return ['status' => CatalogFilter::select('Status', 'All statuses', self::ACTIVE)];
    }

    protected function query(): Builder
    {
        return Department::query()->withCount(['categories', 'productFamilies']);
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $query->when($filters->get('status'), fn (Builder $q, $status) => $q->where('department_is_active', $status === 'active'));
    }

    protected function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'name' => $query->orderBy('department_name'),
            'name_desc' => $query->orderByDesc('department_name'),
            'products' => $query->orderByDesc('product_families_count')->orderBy('department_name'),
            'newest' => $query->orderByDesc('department_created_at'),
            default => $query->orderBy('department_sort_order')->orderBy('department_name'),
        };
        $query->orderByDesc('department_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $this->words($query, $search, ['department_name']);
    }

    protected function load(Builder $query): void {}

    /** @param  Department  $model */
    protected function row(Model $model): array
    {
        return $this->suggestion($model) + [
            'slug' => $model->department_slug,
            'position' => $model->department_sort_order,
            'tax' => TaxCalculator::percent($model->taxRate() ?? $this->tax->rate()),
            'ownTax' => $model->taxRate() !== null,
            'categories' => $model->categories_count,
            'categoriesUrl' => route('admin.categories.index', ['department' => $model->getKey()]),
            'products' => $model->product_families_count,
            'productsUrl' => route('admin.products.index', ['department' => $model->getKey()]),
            'added' => $this->date($model->department_created_at),
        ];
    }

    /** @param  Department  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.departments.show', $model),
            'title' => $model->department_name,
            'note' => '/shop/'.$model->department_slug,
        ] + $this->activeStatus($model->department_is_active);
    }
}
