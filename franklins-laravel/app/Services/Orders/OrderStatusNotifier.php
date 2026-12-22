<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusChanged;
use App\Models\OrderStatusChange;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails the customer about a saved status change. A failed email never undoes the change. */
class OrderStatusNotifier
{
    /** @return bool whether the email was handed to the mail server */
    public function send(OrderStatusChange $change): bool
    {
        $order = $change->order;

        try {
            Mail::to($order->order_email)->send(new OrderStatusChanged(
                $order,
                $change->order_status_change_to,
                deliveryFailed: $change->order_status_change_from === OrderStatus::OutForDelivery && $change->order_status_change_to === OrderStatus::ReadyForPickup,
            ));
        } catch (Throwable $e) {
            Log::error('Order status email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);

            return false;
        }
        $change->forceFill(['order_status_change_emailed_at' => now()])->save();

        return true;
    }
}
