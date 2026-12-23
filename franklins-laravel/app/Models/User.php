<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A customer (or, later, staff) account. Customers must verify their email address before they can
 * open their account pages (MustVerifyEmail); guest checkout does not need an account.
 *
 * The columns Laravel's login, password reset and email verification use keep their standard
 * names (id, email, password, remember_token, email_verified_at, created_at, updated_at);
 * every column the project adds has the user_ prefix (D037).
 */
#[Fillable([
    'user_first_name',
    'user_last_name',
    'email',
    'user_phone',
    'password',
    'user_dob',
    'user_agree_promotions',
    'user_agree_promotions_at',
])]
#[Hidden(['password', 'remember_token', 'user_dob'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SHOP_MANAGER = 'shop_manager';

    /** Roles that may sign in to the Admin Panel (D013). */
    public const STAFF_ROLES = [self::ROLE_ADMIN, self::ROLE_SHOP_MANAGER];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'user_phone_verified_at' => 'datetime',
            'user_dob' => 'date',
            'user_blocked_at' => 'datetime',
            'user_agree_promotions' => 'boolean',
            'user_agree_promotions_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** May this account sign in to the Admin Panel? What only admins may do there is in AdminServiceProvider's gates. */
    public function isStaff(): bool
    {
        return in_array($this->user_role, self::STAFF_ROLES, true);
    }

    public function isAdmin(): bool
    {
        return $this->user_role === self::ROLE_ADMIN;
    }

    /** A blocked customer can't sign in (D061). Set only in the Admin Panel, so it is not mass assignable. */
    public function isBlocked(): bool
    {
        return $this->user_blocked_at !== null;
    }

    public function fullName(): string
    {
        return trim($this->user_first_name.' '.$this->user_last_name) ?: $this->email;
    }

    /** @return HasMany<UserAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class, 'user_id', 'id');
    }

    /** @return HasMany<Wishlist, $this> */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'user_id', 'id');
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'user_id', 'id');
    }

    /** @return HasMany<Cart, $this> */
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class, 'user_id', 'id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    /** @return HasMany<DeliveryClaim, $this> */
    public function deliveryClaims(): HasMany
    {
        return $this->hasMany(DeliveryClaim::class, 'user_id', 'id');
    }
}
