<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Country names for codes stored on products (product_family_country holds ISO 3166-1 alpha-2 codes such
 * as "US"). The list is config/countries.php.
 */
final class Countries
{
    /** Not codes themselves, but often typed. */
    private const ABBREVIATIONS = ['USA' => 'US', 'UK' => 'GB'];

    /** "US" => "United States". A value that isn't a known code (a name typed in full, say) is returned as it is. */
    public static function name(?string $value): string
    {
        $value = trim((string) $value);
        $code = strtoupper($value);

        return strlen($code) === 2 ? (config('countries')[$code] ?? $value) : $value;
    }

    /** The code of a country typed in another way: "united states", "USA" or "us" => "US". What isn't a country is returned as it is. */
    public static function code(?string $value): ?string
    {
        $value = trim((string) $value);
        $code = mb_strtoupper($value);
        $code = self::ABBREVIATIONS[str_replace('.', '', $code)] ?? $code;
        if (isset(config('countries')[$code])) {
            return $code;
        }
        $key = array_search($code, array_map(mb_strtoupper(...), config('countries')), true);

        return $key === false ? ($value === '' ? null : $value) : $key;
    }

    /** Every country by name, to choose from. @return array<string, string> code => name */
    public static function options(): array
    {
        return collect(config('countries'))->sortBy(fn (string $name) => Str::ascii($name), SORT_NATURAL | SORT_FLAG_CASE)->all();
    }
}
