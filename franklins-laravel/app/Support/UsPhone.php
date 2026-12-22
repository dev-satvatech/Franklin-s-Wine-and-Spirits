<?php

namespace App\Support;

/** US phone numbers: 10 digits, typed in any format, with or without a leading 1. */
final class UsPhone
{
    public static function digits(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) === 11 && str_starts_with($digits, '1') ? substr($digits, 1) : $digits;
    }

    public static function isValid(?string $phone): bool
    {
        return strlen(self::digits($phone)) === 10;
    }

    /** "(615) 555-0104" */
    public static function format(string $phone): string
    {
        $d = self::digits($phone);

        return sprintf('(%s) %s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6));
    }
}
