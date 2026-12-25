<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusChanged;
use App\Models\OrderStatusChange;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSender;

/** Emails the customer about a saved status change. A failed email never undoes the change. */
class OrderStatusNotifier
{
    public function __construct(private readonly EmailSender $emails) {}

    public function send(OrderStatusChange $change): EmailResult
    {
        $order = $change->order;
        $result = $this->emails->send($order->order_email, new OrderStatusChanged(
            $order,
            $change->order_status_change_to,
            deliveryFailed: $change->order_status_change_from === OrderStatus::OutForDelivery && $change->order_status_change_to === OrderStatus::ReadyForPickup,
        ), ['order' => $order->order_number]);

        if ($result === EmailResult::Sent) {
            $change->forceFill(['order_status_change_emailed_at' => now()])->save();
        }

        return $result;
    }
}
