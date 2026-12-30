<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One of the stock codes of a BottlePOS item. Codes are strings so leading zeros survive. */
#[Fillable(['pos_item_id', 'pos_item_code'])]
class PosItemCode extends Model
{
    protected $primaryKey = 'pos_item_code_id';

    const CREATED_AT = 'pos_item_code_created_at';

    const UPDATED_AT = 'pos_item_code_updated_at';

    /** @return BelongsTo<PosItem, $this> */
    public function posItem(): BelongsTo
    {
        return $this->belongsTo(PosItem::class, 'pos_item_id', 'pos_item_id');
    }
}
