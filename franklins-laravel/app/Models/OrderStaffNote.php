<?php

namespace App\Models;

use App\Enums\OrderNoteType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A note staff wrote on an order. Only "customer" notes may ever reach the customer site. */
#[Fillable([
    'order_id',
    'user_id',
    'order_staff_note_type',
    'order_staff_note_body',
])]
class OrderStaffNote extends Model
{
    protected $primaryKey = 'order_staff_note_id';

    const CREATED_AT = 'order_staff_note_created_at';

    const UPDATED_AT = 'order_staff_note_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['order_staff_note_type' => OrderNoteType::class];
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
