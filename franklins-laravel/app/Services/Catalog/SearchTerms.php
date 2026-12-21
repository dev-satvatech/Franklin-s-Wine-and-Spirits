<?php

namespace App\Services\Catalog;

/**
 * Cleans up what a shopper typed in the search box: words to look for in names, and the barcode
 * forms to look for when they typed a barcode (always strings, leading zeros kept).
 */
final class SearchTerms
{
    public const MIN_LENGTH = 2;

    public const MAX_LENGTH = 100;

    private const MAX_WORDS = 6;

    /** The trimmed search, or null when it is too short to search for. */
    public static function clean(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $text = trim(preg_replace('/\s+/u', ' ', mb_substr($raw, 0, self::MAX_LENGTH)));

        return mb_strlen($text) >= self::MIN_LENGTH ? $text : null;
    }

    /** @return list<string> distinct words, at most six */
    public static function words(string $search): array
    {
        $words = preg_split('/[\s,]+/u', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);
    }

    /** @return list<string> the barcode as typed and as GTIN-14, when the search is a barcode */
    public static function gtin(string $search): array
    {
        $digits = str_replace([' ', '-'], '', $search);
        if (! ctype_digit($digits) || strlen($digits) < 8 || strlen($digits) > 14) {
            return [];
        }

        return array_values(array_unique(array_filter([$digits, app(GtinNormalizer::class)->normalize($digits)])));
    }

    /** The escape character for LIKE patterns: works the same on MySQL and SQLite. */
    public const LIKE_ESCAPE = '!';

    /** A "contains" LIKE pattern in which "%", "_" and "!" in the search mean themselves. */
    public static function contains(string $value): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value).'%';
    }
}
