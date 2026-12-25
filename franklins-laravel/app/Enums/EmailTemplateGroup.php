<?php

namespace App\Enums;

/** The sections of the Emails page. */
enum EmailTemplateGroup: string
{
    case Orders = 'orders';
    case Events = 'events';
    case Inquiries = 'inquiries';
    case Account = 'account';
    case Store = 'store';

    public function label(): string
    {
        return match ($this) {
            self::Orders => 'Orders',
            self::Events => 'Event bookings',
            self::Inquiries => 'Inquiries and claims',
            self::Account => 'Account',
            self::Store => 'To the store',
        };
    }
}
