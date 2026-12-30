<?php

namespace App\Services\BottlePos;

/** One row of a BottlePOS file: one item, with every stock code and UPC of its cells. Codes are strings, never numbers. */
final readonly class ImportRow
{
    /**
     * @param  int  $number  as a spreadsheet counts: the header is row 1
     * @param  list<string>  $codes  stock codes, the first one first
     * @param  array<array-key, string>  $upcs  GTIN-14 => the code as BottlePOS sent it. PHP turns some keys into numbers: use gtins()
     * @param  list<string>  $invalidUpcs
     * @param  int  $quantity  all quantities of the cell together
     * @param  string|null  $error  why the row can't be imported at all
     */
    public function __construct(
        public int $number,
        public array $codes = [],
        public string $name = '',
        public string $department = '',
        public string $price = '0.00',
        public int $quantity = 0,
        public bool $hidden = false,
        public array $upcs = [],
        public array $invalidUpcs = [],
        public string $size = '',
        public ?string $error = null,
    ) {}

    /** @return list<string> */
    public function gtins(): array
    {
        return array_map(strval(...), array_keys($this->upcs));
    }

    /** The reverse of "Do Not Show To Webstore". Nobody can order a product without a price. */
    public function isActive(): bool
    {
        return ! $this->hidden && (float) $this->price > 0;
    }

    /** Changes when anything an import saves on an existing item changes. */
    public function hash(): string
    {
        return hash('sha256', json_encode([$this->codes, $this->name, $this->department, $this->price, $this->quantity, $this->hidden, $this->gtins(), $this->invalidUpcs], JSON_THROW_ON_ERROR));
    }
}
