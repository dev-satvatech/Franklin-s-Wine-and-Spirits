<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One key/value pair of extra information for a product family. The value is JSON and keeps its type.
 */
#[Fillable([
    'product_family_id',
    'product_family_meta_key',
    'product_family_meta_value',
])]
class ProductFamilyMeta extends Model
{
    protected $table = 'product_family_meta';

    protected $primaryKey = 'product_family_meta_id';

    public $timestamps = false;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_family_meta_value' => 'json',
        ];
    }

    /** @return BelongsTo<ProductFamily, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id', 'product_family_id');
    }
}
