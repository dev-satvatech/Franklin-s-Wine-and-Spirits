<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One key/value pair of extra information for a product item.
 * "value" is stored as JSON and comes back as the same type: string, number, bool or array.
 */
#[Fillable(['product_item_id', 'key', 'value'])]
class ProductItemMeta extends Model
{
    protected $table = 'product_item_meta';

    public $timestamps = false;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class);
    }
}
