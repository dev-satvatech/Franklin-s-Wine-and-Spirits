<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One DoorDash courier trip for a delivery order. No API calls yet (D034).
 */
#[Fillable(['order_id', 'provider', 'external_delivery_id', 'provider_delivery_id', 'status', 'provider_status', 'tracking_url', 'fee_quoted', 'fee_charged', 'pickup_eta', 'dropoff_eta', 'picked_up_at', 'delivered_at', 'cancelled_at', 'cancel_reason'])]
class Delivery extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'fee_quoted' => 'decimal:2',
            'fee_charged' => 'decimal:2',
            'pickup_eta' => 'datetime',
            'dropoff_eta' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsToMany<OrderItem, $this> */
    public function orderItems(): BelongsToMany
    {
        return $this->belongsToMany(OrderItem::class, 'delivery_items')->withPivot('quantity')->withTimestamps();
    }

    /** @return HasMany<DeliveryEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class);
    }
}
