<?php

namespace App\Models;

use Database\Factories\ProductBarcodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A barcode pointing to a product item. Codes are strings so leading zeros survive.
 */
#[Fillable([
    'product_item_id',
    'product_barcode_code_raw',
    'product_barcode_gtin14',
    'product_barcode_kind',
    'product_barcode_source',
])]
class ProductBarcode extends Model
{
    /** @use HasFactory<ProductBarcodeFactory> */
    use HasFactory;

    protected $primaryKey = 'product_barcode_id';

    const CREATED_AT = 'product_barcode_created_at';

    const UPDATED_AT = 'product_barcode_updated_at';

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }
}
