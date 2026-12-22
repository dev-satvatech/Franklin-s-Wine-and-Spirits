<?php

namespace App\Enums;

/** Who can read a note that staff wrote on an order. */
enum OrderNoteType: string
{
    case Admin = 'admin';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin note',
            self::Customer => 'Customer note',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Admin => 'only staff see it',
            self::Customer => 'the customer sees it too',
        };
    }
}
