<?php

namespace App\Enums;

use App\Models\Role;
use App\Models\User;

/** Who wrote a note on an event enquiry or a delivery claim. Customers can't write any (D077); Customer is for notes saved before that. */
enum InquiryNoteAuthor: string
{
    case Admin = 'admin';
    case ShopManager = 'shop_manager';
    case Staff = 'staff';
    case Customer = 'customer';

    public static function forStaff(User $user): self
    {
        return match (true) {
            $user->hasAnyRole([Role::SUPER_ADMIN, Role::ADMIN]) => self::Admin,
            $user->hasRole(Role::SHOP_MANAGER) => self::ShopManager,
            default => self::Staff,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::ShopManager => 'Shop manager',
            self::Staff => 'Staff',
            self::Customer => 'Customer',
        };
    }
}
