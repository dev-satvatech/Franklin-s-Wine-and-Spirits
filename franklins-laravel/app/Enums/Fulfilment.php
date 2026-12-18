<?php

namespace App\Enums;

/** How the customer receives the order (checkout "mode" field). */
enum Fulfilment: string
{
    case Pickup = 'pickup';
    case Delivery = 'delivery';
}
