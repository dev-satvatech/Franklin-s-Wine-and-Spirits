<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One courier trip for a delivery order. No partner API calls yet (D034, D043).
 */
#[Fillable([
    'order_id',
    'delivery_partner_id',
    'delivery_external_delivery_id',
    'delivery_partner_delivery_id',
    'delivery_status',
    'delivery_partner_status',
    'delivery_tracking_url',
    'delivery_fee_quoted',
    'delivery_fee_charged',
    'delivery_currency',
    'delivery_pickup_eta',
    'delivery_dropoff_eta',
    'delivery_picked_up_at',
    'delivery_delivered_at',
    'delivery_cancelled_at',
    'delivery_cancel_reason',
])]
class Delivery extends Model
{
    protected $table = 'deliveries';

    protected $primaryKey = 'delivery_id';

    const CREATED_AT = 'delivery_created_at';

    const UPDATED_AT = 'delivery_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'delivery_status' => DeliveryStatus::class,
            'delivery_fee_quoted' => 'decimal:2',
            'delivery_fee_charged' => 'decimal:2',
            'delivery_pickup_eta' => 'datetime',
            'delivery_dropoff_eta' => 'datetime',
            'delivery_picked_up_at' => 'datetime',
            'delivery_delivered_at' => 'datetime',
            'delivery_cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /** @return BelongsTo<DeliveryPartner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartner::class, 'delivery_partner_id', 'delivery_partner_id');
    }

    /** @return BelongsToMany<OrderItem, $this> */
    public function orderItems(): BelongsToMany
    {
        return $this->belongsToMany(OrderItem::class, 'delivery_items', 'delivery_id', 'order_item_id', 'delivery_id', 'order_item_id')
            ->withPivot('delivery_item_quantity')
            ->withTimestamps('delivery_item_created_at', 'delivery_item_updated_at');
    }

    /** @return HasMany<DeliveryEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'delivery_id', 'delivery_id');
    }
}
