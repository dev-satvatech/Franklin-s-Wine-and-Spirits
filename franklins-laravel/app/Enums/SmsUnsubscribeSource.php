<?php

namespace App\Enums;

enum SmsUnsubscribeSource: string
{
    /** An admin did it, and an admin can undo it. */
    case Admin = 'admin';
    /** The customer replied STOP. Only the customer can sign up again. */
    case Customer = 'customer';

    public function label(): string
    {
        return $this->name;
    }
}
