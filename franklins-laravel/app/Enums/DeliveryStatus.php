<?php

namespace App\Enums;

/**
 * Our own simple delivery status. DoorDash's exact status text is kept separately in
 * deliveries.provider_status until the mapping is checked (D034).
 */
enum DeliveryStatus: string
{
    case Requested = 'requested';
    case Assigned = 'assigned';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
}
