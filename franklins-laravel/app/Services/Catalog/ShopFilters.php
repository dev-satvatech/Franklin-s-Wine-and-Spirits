<?php

namespace App\Services\Catalog;

/**
 * The shopper's filters, sort and page, read from the raw query string.
 *
 * The static site's forms repeat a name for multi-select filters (?varietal=Merlot&varietal=Malbec).
 * PHP's $_GET keeps only the last of those, so the raw query string is parsed here instead. "name[]" is
 * accepted too. Unknown names are ignored, and every value is trimmed and length-limited.
 */
final class ShopFilters
{
    /** Filter names that take several values. */
    public const MULTI = ['subtype', 'varietal', 'style', 'brands', 'country', 'state', 'region', 'size', 'pack', 'strength', 'age', 'price_range', 'content'];

    private const MAX_VALUES = 50;

    private const MAX_LENGTH = 100;

    /** The length of product_tags.product_tag_key. */
    private const MAX_TAG_LENGTH = 191;

    /**
     * @param  array<string, list<string>>  $values  selected values per filter name
     * @param  string|null  $tag  product tag key from the tag menu, e.g. "best-seller"; null for all tags
     */
    public function __construct(
        public readonly array $values = [],
        public readonly ?float $minPrice = null,
        public readonly ?float $maxPrice = null,
        public readonly string $sort = 'featured',
        public readonly int $page = 1,
        public readonly ?string $search = null,
        public readonly string $defaultSort = 'featured',
        public readonly ?string $tag = null,
    ) {}

    /** $defaultSort: the page's own order when no sort is chosen (New Arrivals: newest first). */
    public static function fromQueryString(?string $raw, array $sortOptions, string $defaultSort = 'featured'): self
    {
        $values = [];
        $single = [];

        foreach (explode('&', (string) $raw) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $name = preg_replace('/\[\]$/', '', urldecode($name));
            $value = mb_substr(trim(urldecode($value)), 0, $name === 'tag' ? self::MAX_TAG_LENGTH : self::MAX_LENGTH);

            if ($value === '') {
                continue;
            }

            if (in_array($name, self::MULTI, true)) {
                if (count($values[$name] ?? []) < self::MAX_VALUES && ! in_array($value, $values[$name] ?? [], true)) {
                    $values[$name][] = $value;
                }
            } elseif (in_array($name, ['min_price', 'max_price', 'sort', 'page', 'q', 'tag'], true)) {
                $single[$name] = $value;
            }
        }

        $sort = in_array($single['sort'] ?? '', $sortOptions, true) ? $single['sort'] : $defaultSort;

        return new self(
            $values,
            self::price($single['min_price'] ?? null),
            self::price($single['max_price'] ?? null),
            $sort,
            max(1, min(10000, (int) ($single['page'] ?? 1))),
            SearchTerms::clean($single['q'] ?? null),
            $defaultSort,
            $single['tag'] ?? null,
        );
    }

    /** The same filters for all tags. */
    public function withoutTag(): self
    {
        return new self($this->values, $this->minPrice, $this->maxPrice, $this->sort, $this->page, $this->search, $this->defaultSort);
    }

    /** @return list<string> */
    public function get(string $name): array
    {
        return $this->values[$name] ?? [];
    }

    public function has(string $name): bool
    {
        return $this->get($name) !== [];
    }

    public function isSelected(string $name, string $value): bool
    {
        return in_array($value, $this->get($name), true);
    }

    public function activeCount(): int
    {
        return array_sum(array_map('count', $this->values)) + ($this->minPrice !== null ? 1 : 0) + ($this->maxPrice !== null ? 1 : 0) + ($this->tag !== null ? 1 : 0);
    }

    /**
     * The query string for these filters, with names repeated for multiple values (the site's style).
     * Pass overrides such as ['page' => 3]; null removes a key.
     */
    public function toQueryString(array $overrides = []): string
    {
        $parts = [];
        foreach ($this->values as $name => $list) {
            foreach ($list as $value) {
                $parts[] = rawurlencode($name).'='.rawurlencode($value);
            }
        }

        $single = array_merge([
            'q' => $this->search,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'tag' => $this->tag,
            'sort' => $this->sort === $this->defaultSort ? null : $this->sort,
            'page' => $this->page > 1 ? $this->page : null,
        ], $overrides);

        foreach ($single as $name => $value) {
            if ($value !== null && $value !== '' && ! ($name === 'page' && (int) $value <= 1)) {
                $parts[] = rawurlencode($name).'='.rawurlencode(is_float($value) ? self::number($value) : (string) $value);
            }
        }

        return implode('&', $parts);
    }

    private static function price(?string $value): ?float
    {
        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        return max(0.0, min(1000000.0, (float) $value));
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
