<?php

namespace App\Support;

/**
 * Country names for codes stored on products (product_family_country holds ISO 3166-1 alpha-2 codes such
 * as "US"). The list is config/countries.php.
 */
final class Countries
{
    /** "US" => "United States". A value that isn't a known code (a name typed in full, say) is returned as it is. */
    public static function name(?string $value): string
    {
        $value = trim((string) $value);
        $code = strtoupper($value);

        return strlen($code) === 2 ? (config('countries')[$code] ?? $value) : $value;
    }
}
