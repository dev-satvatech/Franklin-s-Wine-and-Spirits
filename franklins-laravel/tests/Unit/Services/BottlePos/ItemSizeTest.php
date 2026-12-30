<?php

namespace Tests\Unit\Services\BottlePos;

use App\Enums\ImportProblem;
use App\Services\BottlePos\ItemSize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ItemSizeTest extends TestCase
{
    /** @return array<string, array{0: string, 1: list<mixed>, 2?: ImportProblem}> size, volume, unit, pack count, note */
    public static function sizes(): array
    {
        return [
            'millilitres' => ['750ML', ['750', 'ml', 1, null]],
            'litres' => ['1.75L', ['1.75', 'l', 1, null]],
            'LT is litres' => ['1LT', ['1', 'l', 1, null]],
            'ounces, small letters and spaces' => [' 12 oz ', ['12', 'oz', 1, null]],
            'without a zero' => ['.5L', ['0.5', 'l', 1, null]],
            'pack' => ['12PK', [null, null, 12, null]],
            'long-neck bottles' => ['6LN', [null, null, 6, null]],
            'single' => ['SINGLE', [null, null, 1, null]],
            'the tall can has no unit' => ['19.2', ['19.2', 'oz', 1, null]],
            'blank' => ['', [null, null, 1, null], ImportProblem::NoSize],
            'words' => ['MISC', [null, null, 1, 'MISC'], ImportProblem::UnknownSize],
            'unknown unit' => ['7LB', [null, null, 1, '7LB'], ImportProblem::UnknownSize],
            'number without a unit' => ['750', [null, null, 1, '750'], ImportProblem::UnknownSize],
            'nothing in it' => ['0ML', [null, null, 1, '0ML'], ImportProblem::UnknownSize],
        ];
    }

    /** @param  list<mixed>  $expected */
    #[DataProvider('sizes')]
    public function test_a_size_becomes_volume_unit_and_pack(string $text, array $expected, ?ImportProblem $problem = null): void
    {
        $size = ItemSize::parse($text);

        $this->assertSame($expected, [$size->volume, $size->unit, $size->packCount, $size->note]);
        $this->assertSame($problem, $size->problem);
    }
}
