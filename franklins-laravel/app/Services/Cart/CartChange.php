<?php

namespace App\Services\Cart;

/** The result of adding to or changing the cart: whether it worked, the line's quantity now, and what to tell the shopper. */
final readonly class CartChange
{
    public function __construct(
        public bool $ok,
        public int $quantity,
        public string $message,
    ) {}
}
