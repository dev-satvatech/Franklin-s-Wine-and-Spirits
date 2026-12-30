<?php

namespace App\Services\BottlePos;

use App\Enums\ImportProblem;
use App\Models\PosItem;
use App\Models\PosItemCode;
use App\Models\ProductBarcode;
use App\Models\ProductItem;
use Illuminate\Support\Collection;

/**
 * Decides what an import does with each row; it only reads. The preview and the import both use it, so they agree.
 *
 * An item is found by its stock codes and keeps its product. A new one gets the product with its UPC, or a new product. Names
 * are never compared, and a row that could belong to more than one product is held back for staff.
 */
class ImportMatcher
{
    /** @var array<int, int> product item => the row of this file that was linked to it */
    private array $linked = [];

    /**
     * @param  list<ImportRow>  $rows  some of the file's rows, in order
     * @return list<ImportDecision>
     */
    public function decide(ImportFile $file, array $rows): array
    {
        $posItems = $this->posItems($rows);
        $owners = $this->owners($rows);
        $others = PosItem::query()->with('codes')->whereIn('product_item_id', collect($owners)->flatten()->unique())->get()->groupBy('product_item_id');

        return array_map(fn (ImportRow $row) => $this->row($file, $row, $posItems, $owners, $others), $rows);
    }

    /**
     * @param  array<string, PosItem>  $posItems  by "code " and the stock code, because PHP turns "123" into a number
     * @param  array<array-key, list<int>>  $owners  product items by GTIN-14
     * @param  Collection<int, Collection<int, PosItem>>  $others  POS items by product item
     */
    private function row(ImportFile $file, ImportRow $row, array $posItems, array $owners, Collection $others): ImportDecision
    {
        $known = [];
        foreach ($row->codes as $code) {
            if ($posItem = $posItems['code '.ImportFile::key($code)] ?? null) {
                $known[$posItem->getKey()] = $posItem;
            }
        }
        $seen = array_keys($known);
        $refuse = fn (ImportProblem $why, string $reason) => new ImportDecision($row, saves: false, problems: [[$why, $reason, null]], seen: $seen);

        if ($row->error !== null) {
            return $refuse(ImportProblem::Unreadable, $row->error);
        }
        foreach ($row->codes as $code) {
            if (($first = $file->firstRowWithCode($code)) < $row->number) {
                return $refuse(ImportProblem::RepeatedCode, "Stock code {$code} is also on row {$first}, which was used.");
            }
        }
        if (count($known) > 1) {
            return $refuse(ImportProblem::CodeConflict, 'Its stock codes belong to '.count($known).' different items: '.implode(', ', array_map(fn (PosItem $item) => $item->pos_item_name, $known)).'.');
        }

        $posItem = array_values($known)[0] ?? null;
        $product = $posItem?->product_item_id;
        $hold = fn (ImportProblem $why, string $reason, ?string $upc = null) => new ImportDecision($row, $posItem, problems: [[$why, $reason, $upc]], seen: $seen);
        $creates = false;

        if ($product === null) {
            foreach ($row->upcs as $gtin => $upc) {
                if (($first = $file->firstRowWithGtin((string) $gtin)) < $row->number) {
                    return $hold(ImportProblem::SharedUpc, "UPC {$upc} is also on row {$first}. Correct it in BottlePOS.", $upc);
                }
            }
            $found = array_values(array_unique(array_merge(...array_map(fn (string $gtin) => $owners[$gtin] ?? [], $row->gtins()))));
            if (count($found) > 1) {
                return $hold(ImportProblem::UpcConflict, 'Its UPCs belong to '.count($found).' different products on the website.');
            }
            $product = $found[0] ?? null;
            if ($product !== null && ($other = $this->otherRow($file, $row, $product, $others)) !== null) {
                return $hold(ImportProblem::SharedUpc, "Its UPC belongs to the product of row {$other}. Correct it in BottlePOS.", array_values($row->upcs)[0]);
            }
            $creates = $product === null;
            if ($creates && $row->department === '') {
                return $hold(ImportProblem::NoDepartment, 'Category Name is empty, so the product has no department. Add it in BottlePOS and import again.');
            }
        }
        if ($product !== null) {
            $this->linked[$product] = $row->number;
        }

        $problems = $this->warnings($row, $creates);
        $new = [];
        foreach ($row->upcs as $gtin => $upc) {
            $owner = $owners[$gtin] ?? [];
            if (array_diff($owner, [$product]) !== [] || $file->firstRowWithGtin((string) $gtin) < $row->number) {
                $problems[] = [ImportProblem::UpcElsewhere, "UPC {$upc} belongs to another product, so it was not added to this one.", $upc];
            } elseif ($owner === []) {
                $new[] = (string) $gtin;
            }
        }

        return new ImportDecision($row, $posItem, $product, $creates, problems: $problems, seen: $seen, newGtins: $new);
    }

    /** Another row of the same file whose item already has this product: two BottlePOS items must not end up in one product. */
    private function otherRow(ImportFile $file, ImportRow $row, int $product, Collection $others): ?int
    {
        if (isset($this->linked[$product])) {
            return $this->linked[$product];
        }
        foreach ($others[$product] ?? [] as $posItem) {
            foreach ([$posItem->pos_item_bottlepos_id, ...$posItem->codes->pluck('pos_item_code')] as $code) {
                $number = $file->firstRowWithCode($code);
                if ($number !== null && $number !== $row->number) {
                    return $number;
                }
            }
        }

        return null;
    }

    /** @return list<array{ImportProblem, string, string|null}> what staff should check on a row that is imported */
    private function warnings(ImportRow $row, bool $creates): array
    {
        $problems = [];
        foreach ($row->invalidUpcs as $upc) {
            $problems[] = [ImportProblem::InvalidUpc, 'UPC “'.mb_substr($upc, 0, 40).'” is not valid. It is kept, but not used to find the product.', $upc];
        }
        if ($row->upcs === []) {
            $problems[] = [ImportProblem::NoUpc, 'It has no valid UPC, so only its stock code finds it again.', null];
        }
        if ((float) $row->price <= 0) {
            $problems[] = [ImportProblem::NoPrice, 'Its price is $0.00, so it is inactive and can’t be ordered.', null];
        }
        $size = $creates ? ItemSize::parse($row->size)->problem : null;
        if ($size !== null) {
            $problems[] = [$size, $size === ImportProblem::NoSize ? 'Size is empty, so the product has no size.' : 'Size “'.mb_substr($row->size, 0, 40).'” is kept as a note.', null];
        }

        return $problems;
    }

    /**
     * @param  list<ImportRow>  $rows
     * @return array<string, PosItem>
     */
    private function posItems(array $rows): array
    {
        $codes = self::all($rows, fn (ImportRow $row) => $row->codes);

        return [
            ...$this->keyed(PosItem::query()->whereIn('pos_item_bottlepos_id', $codes)->get(), fn (PosItem $item) => [$item->pos_item_bottlepos_id, $item]),
            ...$this->keyed(PosItemCode::query()->with('posItem')->whereIn('pos_item_code', $codes)->get(), fn (PosItemCode $code) => [$code->pos_item_code, $code->posItem]),
        ];
    }

    /** @return array<string, PosItem> */
    private function keyed(Collection $models, callable $pair): array
    {
        $items = [];
        foreach ($models as $model) {
            [$code, $item] = $pair($model);
            $items['code '.ImportFile::key($code)] = $item;
        }

        return $items;
    }

    /**
     * @param  list<ImportRow>  $rows
     * @return array<array-key, list<int>>
     */
    private function owners(array $rows): array
    {
        $gtins = self::all($rows, fn (ImportRow $row) => $row->gtins());
        $owners = [];
        foreach (ProductBarcode::query()->whereIn('product_barcode_gtin14', $gtins)->toBase()->get(['product_barcode_gtin14 as gtin', 'product_item_id as id'])
            ->concat(ProductItem::query()->whereIn('product_item_gtin', $gtins)->toBase()->get(['product_item_gtin as gtin', 'product_item_id as id'])) as $owner) {
            $owners[$owner->gtin] = array_values(array_unique([...$owners[$owner->gtin] ?? [], (int) $owner->id]));
        }

        return $owners;
    }

    /**
     * Every code once. Compared as text: a collection's unique() takes "0123" and "123" for the same number.
     *
     * @param  list<ImportRow>  $rows
     * @return list<string>
     */
    private static function all(array $rows, callable $codes): array
    {
        return array_values(array_unique(array_merge(...array_map($codes, $rows)), SORT_STRING));
    }
}
