<?php

namespace App\Enums;

/** Address type stored in user_addresses and order_addresses: 0 = Billing, 1 = Shipping. */
enum AddressType: int
{
    case Billing = 0;
    case Shipping = 1;
}
