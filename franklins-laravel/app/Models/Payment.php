<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A payment record for an order. COD starts pending; placing is not paying.
 */
#[Fillable([
    'order_id',
    'payment_method',
    'payment_status',
    'payment_amount',
    'payment_paid_at',
    'payment_recorded_by',
    'payment_reference',
])]
class Payment extends Model
{
    protected $primaryKey = 'payment_id';

    const CREATED_AT = 'payment_created_at';

    const UPDATED_AT = 'payment_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_amount' => 'decimal:2',
            'payment_paid_at' => 'datetime',
        ];
    }

    /** Who pressed "Payment Received"; null when it was marked paid by completing the order. @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_recorded_by', 'id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }
}
