<?php

namespace App\Events;

use App\Enums\OrderNotificationType;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Something happened to an order: it was placed (OrderPlacer), edited (OrderEditor), changed status (OrderWorkflow) or DoorDash reported a problem (DeliveryUpdater). */
class OrderActivity implements ShouldDispatchAfterCommit
{
    /** @param  User|null  $staff  who did it; null = the customer, or DoorDash */
    public function __construct(
        public readonly OrderNotificationType $type,
        public readonly Order $order,
        public readonly ?User $staff = null,
        public readonly ?OrderStatusChange $change = null,
        public readonly ?Delivery $delivery = null,
    ) {}
}
