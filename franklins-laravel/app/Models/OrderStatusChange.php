<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One status change, made by staff or reported by DoorDash (the source), kept as history. Written only by OrderWorkflow.
 */
#[Fillable([
    'order_id',
    'user_id',
    'order_status_change_source',
    'order_status_change_from',
    'order_status_change_to',
    'order_status_change_note',
])]
class OrderStatusChange extends Model
{
    protected $primaryKey = 'order_status_change_id';

    const CREATED_AT = 'order_status_change_created_at';

    const UPDATED_AT = 'order_status_change_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'order_status_change_from' => OrderStatus::class,
            'order_status_change_to' => OrderStatus::class,
            'order_status_change_emailed_at' => 'datetime',
        ];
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
