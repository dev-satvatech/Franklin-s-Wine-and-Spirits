<?php

namespace App\Services\Catalog;

use Illuminate\Pagination\LengthAwarePaginator;

/** One listing page: the product cards, the filter options with counts and the total. */
final readonly class ShopResult
{
    /**
     * @param  LengthAwarePaginator<int, array<string, mixed>>  $products  product card data (ProductCardBuilder)
     * @param  array<string, list<array{0: string, 1: int, 2: bool, 3?: string}>>  $facets  filter name => [label, count, selected]; tags also have their name: [key, count, selected, name]
     */
    public function __construct(
        public LengthAwarePaginator $products,
        public array $facets,
        public int $total,
    ) {}
}
