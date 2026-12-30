<?php

namespace Tests\Unit\Services;

use App\Services\Catalog\GtinNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GtinNormalizerTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function validCodes(): array
    {
        return [
            'UPC-A keeps its leading zero' => ['036000291452', '00036000291452'],
            'UPC-A with spaces and dashes' => ['0-36000 29145-2', '00036000291452'],
            'UPC-A that lost its leading zero' => ['88586001895', '00088586001895'],
            'EAN-13' => ['4006381333931', '04006381333931'],
            'GTIN-14 unchanged' => ['00036000291452', '00036000291452'],
            'EAN-8 padded' => ['96385074', '00000096385074'],
            'UPC-E expanded to UPC-A' => ['04252614', '00042100005264'],
        ];
    }

    #[DataProvider('validCodes')]
    public function test_valid_codes_normalise_to_gtin14(string $raw, string $expected): void
    {
        $this->assertSame($expected, (new GtinNormalizer)->normalize($raw));
    }

    /** @return array<string, array{?string}> */
    public static function invalidCodes(): array
    {
        return [
            'wrong check digit' => ['036000291453'],
            'letters' => ['ABC123456789'],
            'too short' => ['12345'],
            'eleven digits that are not a UPC-A without its zero' => ['03600029145'],
            'too long' => ['000360002914520'],
            'BottlePOS placeholder' => ['0000'],
            'empty' => [''],
            'null' => [null],
        ];
    }

    #[DataProvider('invalidCodes')]
    public function test_invalid_codes_return_null(?string $raw): void
    {
        $this->assertNull((new GtinNormalizer)->normalize($raw));
    }

    public function test_result_is_always_a_14_character_string(): void
    {
        $gtin = (new GtinNormalizer)->normalize('036000291452');

        $this->assertIsString($gtin);
        $this->assertSame(14, strlen($gtin));
        $this->assertStringStartsWith('000', $gtin);
    }
}
