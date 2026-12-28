<?php

namespace App\Models;

use App\Services\Access\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * A customer or staff account; what it may do follows from its roles (docs/roles-and-permissions.md). Customers must verify their email address before they can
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
    use HasFactory, HasRoles, Notifiable;

    /** Relations that isStaff() reads. */
    public const STAFF_CHECK = ['roles', 'permissions'];

    /** One set of roles for the website's and the Admin Panel's sign-in. */
    protected string $guard_name = Role::GUARD;

    /** Every account is a customer's, staff included. More roles are given by staff only, never from a form on the website. */
    protected static function booted(): void
    {
        static::created(fn (User $user) => $user->assignRole(Role::CUSTOMER));
    }

    protected function getDefaultGuardName(): string
    {
        return $this->guard_name;
    }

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

    /** May this account sign in to the Admin Panel? For many accounts at once, load STAFF_CHECK with them. */
    public function isStaff(): bool
    {
        return $this->hasPermissionTo(PermissionCatalog::PORTAL);
    }

    /** Allowed everything, in AdminServiceProvider. Elsewhere, ask for a permission with can(). */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    /** The role shown with a staff member's name: the strongest one. */
    public function staffRoleLabel(): string
    {
        return $this->staffRoles()->first()?->label ?? 'Staff';
    }

    /** Accounts that may sign in to the Admin Panel. @param  Builder<User>  $query */
    public function scopeStaff(Builder $query): void
    {
        $query->permission(PermissionCatalog::PORTAL);
    }

    /** Accounts that may not. @param  Builder<User>  $query */
    public function scopeNotStaff(Builder $query): void
    {
        $query->withoutPermission(PermissionCatalog::PORTAL);
    }

    /** Accounts with a role besides Customer, also when none of their roles opens the Admin Panel. @param  Builder<User>  $query */
    public function scopeWithStaffRole(Builder $query): void
    {
        $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', '!=', Role::CUSTOMER));
    }

    /** The roles staff gave this account. @return Collection<int, Role> */
    public function staffRoles(): Collection
    {
        return $this->roles->where('name', '!=', Role::CUSTOMER)->sortBy('id')->values();
    }

    /** A blocked account can't sign in, here or in the Admin Panel (D061). Set only in the Admin Panel, so it is not mass assignable. */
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
