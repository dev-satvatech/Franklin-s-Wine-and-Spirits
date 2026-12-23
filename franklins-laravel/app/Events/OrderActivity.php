<?php

namespace App\Events;

use App\Enums\OrderNotificationType;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Something happened to an order: it was placed (OrderPlacer), edited (OrderEditor) or changed status (OrderWorkflow). */
class OrderActivity implements ShouldDispatchAfterCommit
{
    /** @param  User|null  $staff  who did it; null = the customer */
    public function __construct(
        public readonly OrderNotificationType $type,
        public readonly Order $order,
        public readonly ?User $staff = null,
        public readonly ?OrderStatusChange $change = null,
    ) {}
}
