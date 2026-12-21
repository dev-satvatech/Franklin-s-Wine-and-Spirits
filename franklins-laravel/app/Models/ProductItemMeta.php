<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One key/value pair of extra information for a product item. The value is JSON and keeps its type.
 */
#[Fillable([
    'product_item_id',
    'product_item_meta_key',
    'product_item_meta_value',
])]
class ProductItemMeta extends Model
{
    protected $table = 'product_item_meta';

    protected $primaryKey = 'product_item_meta_id';

    public $timestamps = false;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_item_meta_value' => 'json',
        ];
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }
}
