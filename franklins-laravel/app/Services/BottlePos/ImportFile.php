<?php

namespace App\Services\BottlePos;

use App\Services\Catalog\GtinNormalizer;

/**
 * A CSV file of items from BottlePOS, read as a whole. Columns are found by their name, in any order. A cell can hold several
 * values ("8500, 8501"): the stock codes, UPCs and quantities of one item.
 */
final class ImportFile
{
    /** What an import reads => the column's name. All other columns are ignored, also the costs and suppliers. */
    public const COLUMNS = [
        'codes' => 'Stock Code',
        'upcs' => 'UPC Full',
        'name' => 'Name',
        'size' => 'Size',
        'price' => 'Modifiers Price',
        'department' => 'Category Name',
        'quantity' => 'Qty On Hand',
        'hidden' => 'Do Not Show To Webstore',
    ];

    /** @var array<array-key, int> stock code => the first row that has it */
    private array $codeRows = [];

    /** @var array<array-key, int> GTIN-14 => the first row that has it */
    private array $gtinRows = [];

    /** @param  list<ImportRow>  $rows */
    private function __construct(public readonly array $rows)
    {
        foreach ($rows as $row) {
            foreach ($row->codes as $code) {
                $this->codeRows[self::key($code)] ??= $row->number;
            }
            foreach ($row->gtins() as $gtin) {
                $this->gtinRows[$gtin] ??= $row->number;
            }
        }
    }

    /** @throws ImportException for a file that can't be imported */
    public static function read(string $path, GtinNormalizer $gtin): self
    {
        $file = is_file($path) ? fopen($path, 'rb') : false;
        if ($file === false) {
            throw new ImportException('The stored file could not be opened.');
        }

        try {
            // The mark some programs put at the start of a file.
            if (fread($file, 3) !== "\xEF\xBB\xBF") {
                rewind($file);
            }
            $header = fgetcsv($file, escape: '');
            $columns = self::columns(is_array($header) ? $header : []);
            $rows = [];
            for ($number = 2; ($cells = fgetcsv($file, escape: '')) !== false; $number++) {
                if (trim(implode('', $cells)) !== '') {
                    $rows[] = self::row($number, $cells, $columns, count($header), $gtin);
                }
            }
        } finally {
            fclose($file);
        }

        return $rows === [] ? throw new ImportException('The file has no rows below its header.') : new self($rows);
    }

    /** How stock codes are compared, the same way as the database does. */
    public static function key(string $code): string
    {
        return mb_strtoupper($code);
    }

    public function firstRowWithCode(string $code): ?int
    {
        return $this->codeRows[self::key($code)] ?? null;
    }

    public function firstRowWithGtin(string $gtin): ?int
    {
        return $this->gtinRows[$gtin] ?? null;
    }

    /**
     * @param  list<string|null>  $header
     * @return array<string, int> what an import reads => its place in a row
     */
    private static function columns(array $header): array
    {
        $names = array_map(fn (?string $name) => self::columnName(self::text($name)), $header);
        $columns = $missing = $twice = [];
        foreach (self::COLUMNS as $field => $name) {
            $found = array_keys($names, self::columnName($name), true);
            match (count($found)) {
                0 => $missing[] = $name,
                1 => $columns[$field] = $found[0],
                default => $twice[] = $name,
            };
        }

        return match (true) {
            count($missing) === count(self::COLUMNS) => throw new ImportException('This is not a BottlePOS item file: its first row has none of the expected column names.'),
            $missing !== [] => throw new ImportException('The file has no column named '.implode(', ', $missing).'.'),
            $twice !== [] => throw new ImportException('The file has more than one column named '.implode(', ', $twice).'.'),
            default => $columns,
        };
    }

    private static function columnName(string $name): string
    {
        return mb_strtolower($name);
    }

    /**
     * @param  list<string|null>  $cells
     * @param  array<string, int>  $columns
     */
    private static function row(int $number, array $cells, array $columns, int $width, GtinNormalizer $normalizer): ImportRow
    {
        $cell = array_map(fn (int $place) => self::text($cells[$place] ?? null), $columns);
        $codes = array_values(array_unique(self::values($cell['codes'])));
        $quantities = self::values($cell['quantity']);

        $upcs = $invalid = [];
        foreach (self::values($cell['upcs']) as $upc) {
            if (preg_match('/^0+$/', $upc)) {
                continue; // BottlePOS writes 0000 when there is none
            }
            $code = $normalizer->normalize($upc);
            if ($code === null) {
                $invalid[] = $upc;
            } else {
                $upcs[$code] ??= $upc;
            }
        }

        // "1,299.00" is one price, unlike the lists in other cells.
        $price = preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $cell['price']) ? str_replace(',', '', $cell['price']) : $cell['price'];
        $isNumber = fn (string $value) => preg_match('/^-?\d{1,9}(\.\d+)?$/', $value) === 1;

        $error = match (true) {
            count($cells) > $width && trim(implode('', array_slice($cells, $width))) !== '' => 'The row has more values than the header has columns.',
            $codes === [] => 'Stock Code is empty.',
            array_filter($codes, fn (string $code) => preg_match('/^\d(\.\d+)?E\+\d+$/i', $code) === 1) !== [] => 'A spreadsheet program changed the Stock Code to “'.$codes[0].'”. Use the file as BottlePOS exports it.',
            max(array_map(mb_strlen(...), $codes)) > 64 => 'A Stock Code is longer than 64 characters.',
            $cell['name'] === '' => 'Name is empty.',
            mb_strlen($cell['name']) > 255 => 'Name is longer than 255 characters.',
            mb_strlen($cell['department']) > 255 => 'Category Name is longer than 255 characters.',
            preg_match('/^\d{1,8}(\.\d+)?$/', $price) !== 1 => 'Modifiers Price “'.mb_substr($price, 0, 30).'” is not a price.',
            $quantities === [] || array_filter($quantities, fn (string $value) => ! $isNumber($value)) !== [] => 'Qty On Hand “'.mb_substr($cell['quantity'], 0, 30).'” is not a number.',
            // A pos_items quantity is a whole number of this size.
            abs(array_sum($quantities)) > 2_000_000_000 => 'Qty On Hand is too large.',
            ! in_array($cell['hidden'], ['0', '1'], true) => 'Do Not Show To Webstore “'.mb_substr($cell['hidden'], 0, 30).'” is not 0 or 1.',
            default => null,
        };

        return $error !== null ? new ImportRow($number, $codes, mb_substr($cell['name'], 0, 255), error: $error) : new ImportRow(
            $number, $codes, $cell['name'], $cell['department'],
            price: number_format((float) $price, 2, '.', ''),
            // Rounded down: a part of an item can't be sold.
            quantity: (int) floor(round(array_sum($quantities), 3)),
            hidden: $cell['hidden'] === '1',
            upcs: $upcs,
            invalidUpcs: array_values(array_unique($invalid)),
            size: $cell['size'],
        );
    }

    /** One line without extra spaces, in UTF-8. */
    private static function text(?string $value): string
    {
        $value ??= '';
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
        }

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $value));
    }

    /** @return list<string> */
    private static function values(string $cell): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $cell)), fn (string $value) => $value !== ''));
    }
}
