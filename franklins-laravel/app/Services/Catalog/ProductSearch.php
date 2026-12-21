<?php

namespace App\Services\Catalog;

/**
 * Live suggestions for the header search box: the first few matching products, worked out with the same
 * search and order as the /search results page, so a suggestion is never missing from the results.
 */
class ProductSearch
{
    public function __construct(
        private readonly ShopQuery $query,
        private readonly ProductCardBuilder $cards,
    ) {}

    /** @return list<array<string, mixed>> product cards (name, size, image, price, was, state, product slug) */
    public function suggestions(string $term, ?int $limit = null): array
    {
        $ids = $this->query->familyIds(new ShopScope(search: $term), $limit ?? (int) config('shop.suggestion_limit', 6));

        return array_values($this->cards->forFamilies($ids));
    }
}
