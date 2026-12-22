<?php

namespace App\Services\Catalog;

use App\Models\Department;

/**
 * Which products a shop listing starts from, before the shopper's filters: a department (and category),
 * a brand, a collection tag, a search, the sale, or any mix of them. Every listing page uses the same query and the
 * same template (D047); only the scope differs.
 */
final class ShopScope
{
    /**
     * @param  list<int>|null  $categoryIds  a category and the categories below it
     * @param  string|null  $tag  product tag slug, e.g. "featured" (collections)
     * @param  string|null  $search  the shopper's search words
     * @param  bool  $onSale  only sizes whose BottlePOS sale price is below the regular price
     * @param  bool  $inStock  only sizes with stock on hand (the deals page); other listings keep sold-out products last
     */
    public function __construct(
        public readonly ?Department $department = null,
        public readonly ?array $categoryIds = null,
        public readonly ?int $brandId = null,
        public readonly ?string $tag = null,
        public readonly ?string $search = null,
        public readonly bool $onSale = false,
        public readonly bool $inStock = false,
    ) {}
}
