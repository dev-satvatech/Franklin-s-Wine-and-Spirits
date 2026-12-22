<?php

namespace App\Enums;

/** Placing an order is not paying for it: a payment starts pending. */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Voided = 'voided';
    case Refunded = 'refunded';
}
