<?php

namespace App\Enums;

/** Where someone signed in. */
enum LoginPortal: string
{
    case Website = 'website';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::Staff => 'Staff portal',
        };
    }
}
