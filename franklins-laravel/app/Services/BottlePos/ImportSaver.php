<?php

namespace App\Services\BottlePos;

use App\Enums\ProductStatus;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Support\Str;

/**
 * Saves one row: the POS item with its stock codes and, when it is new, a draft product. An existing product only gets missing
 * UPCs; its name, texts, department, size, images and status belong to the website.
 */
class ImportSaver
{
    public function __construct(private readonly ImportDepartments $departments) {}

    /** @return array{created: int, updated: int, products: int, departments: int} */
    public function save(ImportDecision $decision): array
    {
        $row = $decision->row;
        $counts = ['created' => 0, 'updated' => 0, 'products' => 0, 'departments' => 0];
        $productItemId = $decision->productItemId;

        if ($decision->creates) {
            $place = $this->departments->find($row->department);
            if ($place === null) {
                $place = $this->departments->create($row->department);
                $counts['departments'] = 1;
            }
            $productItemId = $this->createProduct($row, $place, $decision->newGtins[0] ?? null)->getKey();
            $counts['products'] = 1;
        }

        $posItem = $decision->posItem ?? new PosItem(['pos_item_bottlepos_id' => $row->codes[0]]);
        $posItem->fill([
            'product_item_id' => $productItemId,
            'pos_item_name' => $row->name,
            'pos_item_department' => $row->department === '' ? null : $row->department,
            'pos_item_price' => $row->price,
            'pos_item_qty_on_hand' => $row->quantity,
            'pos_item_is_active' => $row->isActive(),
            'pos_item_row_hash' => $row->hash(),
        ]);
        if (! $posItem->exists) {
            $counts['created'] = 1;
        } elseif ($posItem->isDirty()) {
            $counts['updated'] = 1;
        }
        $posItem->fill(['pos_item_last_seen_at' => now(), 'pos_item_missed_syncs' => 0])->save();

        $known = $posItem->codes()->pluck('pos_item_code')->map(ImportFile::key(...));
        foreach ($row->codes as $code) {
            if (! $known->containsStrict(ImportFile::key($code))) {
                $posItem->codes()->create(['pos_item_code' => $code]);
            }
        }
        if ($productItemId !== null) {
            $this->addBarcodes($productItemId, $decision);
        }

        return $counts;
    }

    /** @param  array{department_id: int, category_id: int|null}  $place */
    private function createProduct(ImportRow $row, array $place, ?string $gtin): ProductItem
    {
        $family = ProductFamily::create($place + [
            'product_family_name' => $row->name,
            'product_family_slug' => $this->slug($row),
            'product_family_status' => ProductStatus::Draft,
        ]);

        return $family->items()->create(ItemSize::parse($row->size)->fields() + [
            'product_item_gtin' => $gtin,
            'product_item_status' => ProductStatus::Draft,
        ]);
    }

    /** The name; with the size when another product has that address, and else with a number. */
    private function slug(ImportRow $row): string
    {
        $name = trim(Str::limit(Str::slug($row->name), 200, ''), '-') ?: 'product';
        $sized = trim(Str::limit(Str::slug($row->name.' '.str_replace('.', '-', $row->size)), 230, ''), '-') ?: $name;
        $isFree = fn (string $slug) => ProductFamily::query()->where('product_family_slug', $slug)->doesntExist();
        if ($isFree($name)) {
            return $name;
        }
        for ($slug = $sized, $i = 2; ! $isFree($slug); $i++) {
            $slug = $sized.'-'.$i;
        }

        return $slug;
    }

    private function addBarcodes(int $productItemId, ImportDecision $decision): void
    {
        $barcodes = (new ProductItem)->forceFill(['product_item_id' => $productItemId])->barcodes();
        foreach ($decision->newGtins as $gtin) {
            $barcodes->create(['product_barcode_code_raw' => mb_substr($decision->row->upcs[$gtin], 0, 32), 'product_barcode_gtin14' => $gtin]);
        }
        foreach ($decision->row->invalidUpcs as $upc) {
            $barcodes->firstOrCreate(['product_barcode_code_raw' => mb_substr($upc, 0, 32), 'product_barcode_gtin14' => null]);
        }
    }
}
