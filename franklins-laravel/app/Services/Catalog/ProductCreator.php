<?php

namespace App\Services\Catalog;

use App\Enums\ContentSource;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Products\ProductContentService;
use App\Support\RichText;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Adds a product family with its product items, all or nothing. An item gets its UPC here, because that is how the BottlePOS
 * import finds it (ImportMatcher); price and stock only come from there.
 */
class ProductCreator
{
    /** Where the barcode came from (product_barcodes.product_barcode_source). */
    public const BARCODE_SOURCE = 'staff';

    public function __construct(private readonly ProductContentService $content, private readonly GtinNormalizer $gtins) {}

    /**
     * @param  array<string, mixed>  $family  columns of product_families; the items get its status
     * @param  list<array<string, mixed>>  $items  columns of product_items, with "upc" and "tags"
     */
    public function create(array $family, array $items, User $staff): ProductFamily
    {
        $family['product_family_description'] = RichText::clean($family['product_family_description'] ?? null);

        $created = DB::transaction(function () use ($family, $items) {
            // Empty fields are left out, here and for the items: only what staff filled in is locked against enrichment.
            $this->content->updateFamily($created = new ProductFamily, array_filter($family, fn (mixed $value) => $value !== null), ContentSource::Staff);
            foreach ($items as $position => $fields) {
                $this->addItem($created, $fields + ['product_item_status' => $family['product_family_status'], 'product_item_sort_order' => $position]);
            }

            return $created;
        });
        Log::info('Product created', ['product_family_id' => $created->getKey(), 'items' => count($items), 'by_user_id' => $staff->getKey()]);

        return $created;
    }

    /** @param  array<string, mixed>  $fields */
    private function addItem(ProductFamily $family, array $fields): void
    {
        $gtin = $this->gtins->normalize($fields['upc']);
        /** @var ProductItem $item */
        $item = $family->items()->create(['product_item_gtin' => $gtin]);
        $item->barcodes()->create([
            'product_barcode_code_raw' => trim($fields['upc']), 'product_barcode_gtin14' => $gtin, 'product_barcode_source' => self::BARCODE_SOURCE,
        ]);
        $this->content->updateItem($item, array_filter(Arr::except($fields, ['upc', 'tags']), fn (mixed $value) => $value !== null), ContentSource::Staff);
        $item->tags()->sync($fields['tags'] ?? []);
    }
}
