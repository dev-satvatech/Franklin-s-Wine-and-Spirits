<?php

namespace App\Listeners;

use App\Events\OrderActivity;
use App\Notifications\OrderActivityNotification;
use App\Services\Notifications\NotificationTypes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Tells the staff chosen for this kind of event. Laravel finds this class by itself. A failure never undoes or stops the order. */
class NotifyStaffAboutOrder
{
    public function __construct(private readonly NotificationTypes $types) {}

    public function handle(OrderActivity $event): void
    {
        try {
            Notification::send($this->types->recipients($event->type), OrderActivityNotification::from($event));
        } catch (Throwable $e) {
            Log::error('Staff notification failed', ['order' => $event->order->order_number, 'type' => $event->type->value, 'error' => $e->getMessage()]);
        }
    }
}
