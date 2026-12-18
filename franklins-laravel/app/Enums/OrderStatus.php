<?php

namespace App\Enums;

/**
 * Order status. Only "received" is used until the full order flow is confirmed (D008).
 */
enum OrderStatus: string
{
    case Received = 'received';
}
