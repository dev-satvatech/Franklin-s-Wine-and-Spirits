<?php

namespace App\Enums;

/**
 * Payment method. COD covers both pay at pickup and pay the driver; orders.fulfilment says
 * which (D017). Future methods are added here (D015).
 */
enum PaymentMethod: string
{
    case Cod = 'cod';
}
