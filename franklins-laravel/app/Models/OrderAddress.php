<?php

namespace App\Models;

use App\Enums\AddressType;
use Database\Factories\OrderAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A billing or shipping address snapshot for an order.
 */
#[Fillable([
    'order_id',
    'order_address_type',
    'order_address_first_name',
    'order_address_last_name',
    'order_address_company',
    'order_address_phone',
    'order_address_line_1',
    'order_address_line_2',
    'order_address_city',
    'order_address_state',
    'order_address_postal_code',
    'order_address_country',
    'order_address_delivery_instructions',
])]
class OrderAddress extends Model
{
    /** @use HasFactory<OrderAddressFactory> */
    use HasFactory;

    protected $table = 'order_addresses';

    protected $primaryKey = 'order_address_id';

    const CREATED_AT = 'order_address_created_at';

    const UPDATED_AT = 'order_address_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'order_address_type' => AddressType::class,
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }
}
