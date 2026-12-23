<?php

namespace App\Enums;

use App\Models\User;

/** Who wrote a note on an event enquiry or a delivery claim. Customers can't write any (D077); Customer is for notes saved before that. */
enum InquiryNoteAuthor: string
{
    case Admin = 'admin';
    case ShopManager = 'shop_manager';
    case Customer = 'customer';

    public static function forStaff(User $user): self
    {
        return $user->isAdmin() ? self::Admin : self::ShopManager;
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::ShopManager => 'Shop manager',
            self::Customer => 'Customer',
        };
    }
}
