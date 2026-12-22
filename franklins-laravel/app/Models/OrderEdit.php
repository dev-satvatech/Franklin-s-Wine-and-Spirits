<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One saved "Edit order", kept as history. Written only by OrderEditor. */
#[Fillable(['order_id', 'user_id', 'order_edit_changes'])]
class OrderEdit extends Model
{
    protected $primaryKey = 'order_edit_id';

    const CREATED_AT = 'order_edit_created_at';

    const UPDATED_AT = 'order_edit_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['order_edit_changes' => 'array'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /** The staff member. @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
