<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonInterface;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A coupon customers can enter at checkout.
 *
 * The helpers below answer the simple yes/no checks a coupon validator needs (status, expiry,
 * spend range, usage limits, product lists). App\Services\Coupons\CouponCalculator combines them for the
 * cart; what the product and product-type lists refer to is still to be confirmed (D044).
 * Usage limits of 0 mean "no limit".
 */
#[Fillable([
    'coupon_code',
    'coupon_description',
    'coupon_discount_type',
    'coupon_amount',
    'coupon_allow_free_delivery',
    'coupon_expiry_date',
    'coupon_minimum_spend',
    'coupon_maximum_spend',
    'coupon_individual_use',
    'coupon_products',
    'coupon_exclude_products',
    'coupon_product_type',
    'coupon_exclude_product_type',
    'coupon_usage_limit',
    'coupon_usage_limit_product',
    'coupon_usage_per_user',
    'coupon_used',
    'coupon_status',
])]
class Coupon extends Model implements OwnsImages
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory, HasImages;

    protected $primaryKey = 'coupon_id';

    const CREATED_AT = 'coupon_created_at';

    const UPDATED_AT = 'coupon_updated_at';

    public static function imageSlots(): array
    {
        return [new ImageSlot('image', 'Image', MediaUsage::Coupon, ['card', 'large'], minWidth: 200, minHeight: 200, hint: 'Kept for later. The website doesn’t show it yet.')];
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'coupon_discount_type' => CouponDiscountType::class,
            'coupon_amount' => 'decimal:2',
            'coupon_allow_free_delivery' => 'boolean',
            'coupon_expiry_date' => 'date',
            'coupon_minimum_spend' => 'decimal:2',
            'coupon_maximum_spend' => 'decimal:2',
            'coupon_individual_use' => 'boolean',
            'coupon_usage_limit' => 'integer',
            'coupon_usage_limit_product' => 'integer',
            'coupon_usage_per_user' => 'integer',
            'coupon_used' => 'integer',
            'coupon_status' => CouponStatus::class,
        ];
    }

    /** @return HasMany<OrderAppliedCoupon, $this> */
    public function appliedCoupons(): HasMany
    {
        return $this->hasMany(OrderAppliedCoupon::class, 'coupon_id', 'coupon_id');
    }

    /**
     * Coupons a shopper could use today: active, not past the expiry date, uses left overall, and worth
     * something (a discount or free delivery). The same checks as isActive(), isExpired() and hasUsesLeft().
     *
     * @param  Builder<Coupon>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('coupon_status', CouponStatus::Active->value)
            ->where(fn (Builder $q) => $q->whereNull('coupon_expiry_date')->orWhere('coupon_expiry_date', '>=', now(StoreSettings::timezone())->toDateString()))
            ->where(fn (Builder $q) => $q->where('coupon_usage_limit', 0)->orWhereColumn('coupon_used', '<', 'coupon_usage_limit'))
            ->where(fn (Builder $q) => $q->where('coupon_amount', '>', 0)->orWhere('coupon_allow_free_delivery', true));
    }

    public function isActive(): bool
    {
        return $this->coupon_status === CouponStatus::Active;
    }

    /** Expired when today, in the store's time zone, is after the expiry date (the expiry date itself still counts). */
    public function isExpired(?CarbonInterface $today = null): bool
    {
        $today ??= now(StoreSettings::timezone());

        return $this->coupon_expiry_date !== null
            && $this->coupon_expiry_date->toDateString() < $today->toDateString();
    }

    /** Whether the cart subtotal is within the minimum and (optional) maximum spend. */
    public function allowsSpend(string|float $subtotal): bool
    {
        $subtotal = (float) $subtotal;

        if ($subtotal < (float) $this->coupon_minimum_spend) {
            return false;
        }

        return $this->coupon_maximum_spend === null || $subtotal <= (float) $this->coupon_maximum_spend;
    }

    /** Whether the overall usage limit still has room (0 = no limit). */
    public function hasUsesLeft(): bool
    {
        return $this->coupon_usage_limit === 0 || $this->coupon_used < $this->coupon_usage_limit;
    }

    /** How many orders this customer has placed with this coupon. */
    public function timesUsedBy(User $user): int
    {
        return $this->appliedCoupons()
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->id))
            ->count();
    }

    /**
     * How many orders a customer has placed with this coupon: orders on their account, or (for guests) orders
     * placed with their email address.
     */
    public function timesUsedByCustomer(?User $user, ?string $email = null): int
    {
        if ($user === null && ($email === null || $email === '')) {
            return 0;
        }

        return $this->appliedCoupons()
            ->whereHas('order', function ($order) use ($user, $email) {
                $order->where(function ($q) use ($user, $email) {
                    if ($user !== null) {
                        $q->orWhere('user_id', $user->getKey());
                    }
                    if ($email !== null && $email !== '') {
                        $q->orWhereRaw('LOWER(order_email) = ?', [mb_strtolower($email)]);
                    }
                });
            })
            ->count();
    }

    /** Whether this customer may use it again (0 = no limit). */
    public function hasUsesLeftFor(User $user): bool
    {
        return $this->coupon_usage_per_user === 0 || $this->timesUsedBy($user) < $this->coupon_usage_per_user;
    }

    /** @return list<string> */
    public function productList(): array
    {
        return self::splitList($this->coupon_products);
    }

    /** @return list<string> */
    public function excludedProductList(): array
    {
        return self::splitList($this->coupon_exclude_products);
    }

    /** @return list<string> */
    public function productTypeList(): array
    {
        return self::splitList($this->coupon_product_type);
    }

    /** @return list<string> */
    public function excludedProductTypeList(): array
    {
        return self::splitList($this->coupon_exclude_product_type);
    }

    /**
     * Turn a comma-separated list into trimmed values, without empty entries.
     *
     * @return list<string>
     */
    public static function splitList(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($v) => $v !== ''));
    }
}
