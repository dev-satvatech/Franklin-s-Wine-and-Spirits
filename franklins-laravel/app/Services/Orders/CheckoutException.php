<?php

namespace App\Services\Orders;

use RuntimeException;

/** The order could not be placed as it stands (cart changed, sold out, below the delivery minimum). */
class CheckoutException extends RuntimeException
{
    /** @param  string  $back  "cart" or "checkout": where the shopper should go to sort it out */
    public function __construct(string $message, public readonly string $back = 'checkout')
    {
        parent::__construct($message);
    }
}
