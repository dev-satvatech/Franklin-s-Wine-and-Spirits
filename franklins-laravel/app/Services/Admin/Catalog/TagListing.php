<?php

namespace App\Services\Admin\Catalog;

use App\Models\ProductItem;
use App\Models\ProductTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends CatalogListing<ProductTag> */
class TagListing extends CatalogListing
{
    public function noun(): string
    {
        return 'tag';
    }

    public function placeholder(): string
    {
        return 'Tag name or slug';
    }

    public function route(): string
    {
        return 'admin.tags.index';
    }

    public function sorts(): array
    {
        return ['' => 'Sort: Name A to Z', 'name_desc' => 'Sort: Name Z to A', 'products' => 'Sort: Most products', 'newest' => 'Sort: Newest first', 'oldest' => 'Sort: Oldest first'];
    }

    protected function defineFilters(): array
    {
        return ['status' => CatalogFilter::select('Status', 'All statuses', self::ACTIVE)];
    }

    /** Tags are on sizes; the number is of products, as in the products list. */
    protected function query(): Builder
    {
        return ProductTag::query()->select('product_tags.*')->selectSub(
            ProductItem::query()->toBase()->join('product_tag_map as m', 'm.product_item_id', '=', 'product_items.product_item_id')
                ->whereColumn('m.product_tag_id', 'product_tags.product_tag_id')
                ->selectRaw('COUNT(DISTINCT product_items.product_family_id)'),
            'products_count',
        );
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $query->when($filters->get('status'), fn (Builder $q, $status) => $q->where('product_tag_is_active', $status === 'active'));
    }

    protected function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'name_desc' => $query->orderByDesc('product_tag_name'),
            'products' => $query->orderByDesc('products_count')->orderBy('product_tag_name'),
            'newest' => $query->orderByDesc('product_tag_created_at'),
            'oldest' => $query->orderBy('product_tag_created_at')->orderBy('product_tag_id'),
            default => $query->orderBy('product_tag_name'),
        };
        $query->orderByDesc('product_tag_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $this->words($query, $search, ['product_tag_name', 'product_tag_slug']);
    }

    protected function load(Builder $query): void
    {
        $query->with('media');
    }

    /** @param  ProductTag  $model */
    protected function row(Model $model): array
    {
        return $this->suggestion($model) + [
            'id' => $model->getKey(),
            'active' => $model->product_tag_is_active,
            'slug' => $model->product_tag_slug,
            'tag' => $model,
            'products' => (int) $model->products_count,
            'productsUrl' => route('admin.products.index', ['tag' => $model->getKey()]),
            'added' => $this->date($model->product_tag_created_at),
        ];
    }

    /** @param  ProductTag  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.tags.show', $model),
            'title' => $model->product_tag_name,
            'note' => $model->product_tag_slug,
        ] + $this->activeStatus($model->product_tag_is_active);
    }
}
