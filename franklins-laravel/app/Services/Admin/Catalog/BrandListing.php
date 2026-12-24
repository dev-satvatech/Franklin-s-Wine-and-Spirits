<?php

namespace App\Services\Admin\Catalog;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends CatalogListing<Brand> */
class BrandListing extends CatalogListing
{
    public function noun(): string
    {
        return 'brand';
    }

    public function placeholder(): string
    {
        return 'Brand name or slug';
    }

    public function route(): string
    {
        return 'admin.brands.index';
    }

    public function sorts(): array
    {
        return ['' => 'Sort: Name A to Z', 'name_desc' => 'Sort: Name Z to A', 'products' => 'Sort: Most products', 'newest' => 'Sort: Newest first', 'oldest' => 'Sort: Oldest first'];
    }

    protected function defineFilters(): array
    {
        return ['status' => CatalogFilter::select('Status', 'All statuses', self::ACTIVE)];
    }

    protected function query(): Builder
    {
        return Brand::query()->withCount('productFamilies');
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $query->when($filters->get('status'), fn (Builder $q, $status) => $q->where('brand_is_active', $status === 'active'));
    }

    protected function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'name_desc' => $query->orderByDesc('brand_name'),
            'products' => $query->orderByDesc('product_families_count')->orderBy('brand_name'),
            'newest' => $query->orderByDesc('brand_created_at'),
            'oldest' => $query->orderBy('brand_created_at')->orderBy('brand_id'),
            default => $query->orderBy('brand_name'),
        };
        $query->orderByDesc('brand_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $this->words($query, $search, ['brand_name', 'brand_slug']);
    }

    protected function load(Builder $query): void
    {
        $query->with('media');
    }

    /** @param  Brand  $model */
    protected function row(Model $model): array
    {
        return $this->suggestion($model) + [
            'id' => $model->getKey(),
            'slug' => $model->brand_slug,
            'logo' => $model->imageUrlFor('logo', 'thumb'),
            'products' => $model->product_families_count,
            'added' => $this->date($model->brand_created_at),
            'deleteUrl' => route('admin.brands.destroy', $model),
        ];
    }

    /** @param  Brand  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.brands.show', $model),
            'title' => $model->brand_name,
            'note' => $model->brand_slug,
        ] + $this->activeStatus($model->brand_is_active);
    }
}
