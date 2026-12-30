<?php

namespace App\Services\Catalog;

/**
 * Turns a raw barcode into a GTIN-14 string, the key used to match BottlePOS items to
 * product items. Barcodes are always handled as strings, so leading zeros survive.
 *
 * Rules (proposal section 3.6, confirm under D003):
 * - spaces and dashes are removed; any other non-digit makes the code invalid;
 * - 12 (UPC-A), 13 (EAN-13) and 14 (GTIN-14) digits are left-padded to 14;
 * - 11 digits are a UPC-A that lost its leading zero (as in BottlePOS's CSV files): the zero is put back;
 * - 8 digits starting with 0 or 1 are UPC-E and are expanded to UPC-A first;
 *   other 8-digit codes are EAN-8 and are padded;
 * - the check digit must be correct, otherwise the code is invalid (null).
 *
 * An invalid code is not guessed at: the caller keeps the raw code and flags it for review.
 */
class GtinNormalizer
{
    public function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $code = str_replace([' ', '-'], '', trim($raw));

        if ($code === '' || ! ctype_digit($code)) {
            return null;
        }

        $length = strlen($code);

        if ($length === 8 && ($code[0] === '0' || $code[0] === '1')) {
            $code = $this->expandUpcE($code);
            $length = 12;
        }

        if ($length === 11) {
            $code = '0'.$code;
            $length = 12;
        }

        if (! in_array($length, [8, 12, 13, 14], true)) {
            return null;
        }

        $gtin = str_pad($code, 14, '0', STR_PAD_LEFT);

        return $this->hasValidCheckDigit($gtin) ? $gtin : null;
    }

    /**
     * Check a GTIN of any length: weights 3 and 1 alternate from the right, skipping the check digit.
     */
    public function hasValidCheckDigit(string $gtin): bool
    {
        if (! ctype_digit($gtin) || strlen($gtin) < 8) {
            return false;
        }

        return $this->checkDigit(substr($gtin, 0, -1)) === (int) substr($gtin, -1);
    }

    public function checkDigit(string $digitsWithoutCheck): int
    {
        $sum = 0;
        $reversed = strrev($digitsWithoutCheck);

        for ($i = 0, $n = strlen($reversed); $i < $n; $i++) {
            $sum += (int) $reversed[$i] * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Expand an 8-digit UPC-E (number system, six digits, check digit) to a 12-digit UPC-A.
     * The check digit carries over unchanged.
     */
    public function expandUpcE(string $upcE): string
    {
        [$system, $d, $check] = [$upcE[0], substr($upcE, 1, 6), $upcE[7]];

        $body = match ($d[5]) {
            '0', '1', '2' => $d[0].$d[1].$d[5].'0000'.$d[2].$d[3].$d[4],
            '3' => $d[0].$d[1].$d[2].'00000'.$d[3].$d[4],
            '4' => $d[0].$d[1].$d[2].$d[3].'00000'.$d[4],
            default => $d[0].$d[1].$d[2].$d[3].$d[4].'0000'.$d[5],
        };

        return $system.$body.$check;
    }
}
