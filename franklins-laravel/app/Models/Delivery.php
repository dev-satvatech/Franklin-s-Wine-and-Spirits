<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\DoorDashEnvironment;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One courier trip for a delivery order, or only a rate for one. DoorDash trips are written by App\Services\DoorDash.
 */
#[Fillable([
    'order_id',
    'delivery_partner_id',
    'delivery_environment',
    'delivery_external_delivery_id',
    'delivery_partner_delivery_id',
    'delivery_status',
    'delivery_partner_status',
    'delivery_support_reference',
    'delivery_dasher_name',
    'delivery_tracking_url',
    'delivery_fee_quoted',
    'delivery_fee_charged',
    'delivery_tax',
    'delivery_tip',
    'delivery_return_fee',
    'delivery_currency',
    'delivery_quote_expires_at',
    'delivery_booked_at',
    'delivery_booked_by',
    'delivery_checked_at',
    'delivery_pickup_eta',
    'delivery_dropoff_eta',
    'delivery_picked_up_at',
    'delivery_delivered_at',
    'delivery_cancelled_at',
    'delivery_cancel_reason',
    'delivery_cancel_emails_customer',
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
            'delivery_environment' => DoorDashEnvironment::class,
            'delivery_tax' => 'decimal:2',
            'delivery_tip' => 'decimal:2',
            'delivery_return_fee' => 'decimal:2',
            'delivery_quote_expires_at' => 'datetime',
            'delivery_booked_at' => 'datetime',
            'delivery_checked_at' => 'datetime',
            'delivery_cancel_emails_customer' => 'boolean',
            'delivery_fee_quoted' => 'decimal:2',
            'delivery_fee_charged' => 'decimal:2',
            'delivery_pickup_eta' => 'datetime',
            'delivery_dropoff_eta' => 'datetime',
            'delivery_picked_up_at' => 'datetime',
            'delivery_delivered_at' => 'datetime',
            'delivery_cancelled_at' => 'datetime',
        ];
    }

    /** What was booked with DoorDash, without mere rates. @param  Builder<self>  $query */
    public function scopeBookedWithDoorDash(Builder $query, DoorDashEnvironment $environment): void
    {
        $query->where('delivery_environment', $environment)->where('delivery_status', '!=', DeliveryStatus::Quoted);
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('delivery_status', DeliveryStatus::ACTIVE);
    }

    /** A driver is booked who really comes for the order, or stands for one on a test copy. @param  Builder<self>  $query */
    public function scopeHoldingOrder(Builder $query): void
    {
        $query->active()->whereIn('delivery_environment', array_filter(DoorDashEnvironment::cases(), fn (DoorDashEnvironment $environment) => $environment->changesOrders()));
    }

    public function isSandbox(): bool
    {
        return $this->delivery_environment === DoorDashEnvironment::Sandbox;
    }

    /** A rate that can still be booked. */
    public function isOpenQuote(): bool
    {
        return $this->delivery_status === DeliveryStatus::Quoted && (bool) $this->delivery_quote_expires_at?->isFuture();
    }

    public function feeCents(): int
    {
        return Money::toCents($this->delivery_fee_charged ?? $this->delivery_fee_quoted);
    }

    /** What the store pays for it. A trip that was cancelled before pickup, or never booked, costs nothing. DoorDashReport has the same sum in SQL. */
    public function costCents(): int
    {
        return in_array($this->delivery_status, [DeliveryStatus::Cancelled, DeliveryStatus::Failed], true) && $this->delivery_picked_up_at === null ? 0
            : $this->feeCents() + Money::toCents($this->delivery_tax) + Money::toCents($this->delivery_tip) + Money::toCents($this->delivery_return_fee);
    }

    /** The partner's page where the trip can be followed; null when it is not a web address. */
    public function trackingUrl(): ?string
    {
        $url = (string) $this->delivery_tracking_url;

        return preg_match('#^https?://#i', $url) ? $url : null;
    }

    /** The staff member who booked it. @return BelongsTo<User, $this> */
    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_booked_by', 'id');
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
