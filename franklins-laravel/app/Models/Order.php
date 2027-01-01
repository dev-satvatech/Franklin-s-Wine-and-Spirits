<?php

namespace App\Models;

use App\Enums\AddressType;
use App\Enums\DeliveryMethod;
use App\Enums\Fulfilment;
use App\Enums\OrderNoteType;
use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A placed order. Contact details are a snapshot; addresses are in order_addresses.
 */
#[Fillable([
    'user_id',
    'order_number',
    'order_status',
    'order_fulfilment',
    'order_scheduled_for',
    'order_delivery_minutes',
    'order_first_name',
    'order_last_name',
    'order_email',
    'order_phone',
    'order_notes',
    'order_billing_same_as_shipping',
    'order_subtotal',
    'order_discount_total',
    'order_delivery_fee',
    'order_tax_total',
    'order_tip_amount',
    'order_tip_percent',
    'order_total',
    'order_age_confirmed_at',
    'order_placed_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $primaryKey = 'order_id';

    const CREATED_AT = 'order_created_at';

    const UPDATED_AT = 'order_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
            'order_status' => OrderStatus::class,
            'order_fulfilment' => Fulfilment::class,
            'order_delivery_method' => DeliveryMethod::class,
            'order_scheduled_for' => 'datetime',
            'order_delivery_minutes' => 'integer',
            'order_billing_same_as_shipping' => 'boolean',
            'order_subtotal' => 'decimal:2',
            'order_discount_total' => 'decimal:2',
            'order_delivery_fee' => 'decimal:2',
            'order_tax_total' => 'decimal:2',
            'order_tip_amount' => 'decimal:2',
            'order_tip_percent' => 'integer',
            'order_total' => 'decimal:2',
            'order_age_confirmed_at' => 'datetime',
            'order_id_checked_at' => 'datetime',
            'order_placed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    /** @return HasMany<OrderAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class, 'order_id', 'order_id');
    }

    /** @return HasMany<OrderAppliedCoupon, $this> */
    public function appliedCoupons(): HasMany
    {
        return $this->hasMany(OrderAppliedCoupon::class, 'order_id', 'order_id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id', 'order_id');
    }

    /** @return HasMany<Delivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'order_id', 'order_id');
    }

    /** Staff status changes, oldest first. @return HasMany<OrderStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class, 'order_id', 'order_id')->orderBy('order_status_change_id');
    }

    /** Notes staff wrote, oldest first: admin and customer notes. Admin Panel only. @return HasMany<OrderStaffNote, $this> */
    public function staffNotes(): HasMany
    {
        return $this->hasMany(OrderStaffNote::class, 'order_id', 'order_id')->orderBy('order_staff_note_id');
    }

    /** What staff changed with "Edit order", oldest first. @return HasMany<OrderEdit, $this> */
    public function edits(): HasMany
    {
        return $this->hasMany(OrderEdit::class, 'order_id', 'order_id')->orderBy('order_edit_id');
    }

    /** The staff notes the customer may read. @return HasMany<OrderStaffNote, $this> */
    public function customerNotes(): HasMany
    {
        return $this->staffNotes()->where('order_staff_note_type', OrderNoteType::Customer);
    }

    /** The staff member who checked the customer's ID. @return BelongsTo<User, $this> */
    public function idCheckedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'order_id_checked_by', 'id');
    }

    public function shippingAddress(): ?OrderAddress
    {
        return $this->addresses->firstWhere('order_address_type', AddressType::Shipping);
    }

    /** The billing address; when it is the same as shipping, only the shipping row is stored. */
    public function billingAddress(): ?OrderAddress
    {
        return $this->order_billing_same_as_shipping
            ? $this->shippingAddress()
            : $this->addresses->firstWhere('order_address_type', AddressType::Billing);
    }
}
