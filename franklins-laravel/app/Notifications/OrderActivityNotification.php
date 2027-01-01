<?php

namespace App\Notifications;

use App\Enums\DeliveryStatus;
use App\Enums\Fulfilment;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Events\OrderActivity;
use App\Services\Admin\OrderStatusView;
use App\Services\Orders\OrderWorkflow;
use App\Support\Money;
use Illuminate\Notifications\Notification;

/** An order event on the Admin Panel's Notifications page. The words are saved, so they stay as they were at that moment. */
class OrderActivityNotification extends Notification
{
    public function __construct(
        private readonly OrderNotificationType $type,
        private readonly int $orderNumber,
        private readonly string $title,
        private readonly string $body,
    ) {}

    public static function from(OrderActivity $event): self
    {
        $order = $event->order;
        $by = $event->staff ? 'By '.$event->staff->fullName().'.' : ($event->change?->order_status_change_source === OrderWorkflow::DOORDASH ? 'By DoorDash.' : '');
        $change = $event->change;
        $reason = ($why = $event->delivery?->delivery_cancel_reason) ? ' Reason: '.$why.'.' : '';

        $choose = 'Press “Send again” or “Cancel order” on the order.';
        $failed = $order->order_status === OrderStatus::DeliveryFailed;

        [$title, $body] = match ($event->type) {
            OrderNotificationType::Created => ["New order #{$order->order_number}", implode(' · ', [
                trim($order->order_first_name.' '.$order->order_last_name),
                $order->order_fulfilment === Fulfilment::Delivery ? 'Delivery' : 'Pickup',
                Money::format(Money::toCents($order->order_total)),
            ])],
            OrderNotificationType::Updated => ["Order #{$order->order_number} was edited", $by],
            OrderNotificationType::StatusChanged => [
                "Order #{$order->order_number} is now ".OrderStatusView::label($order->order_status),
                trim(($change ? 'Was '.OrderStatusView::label($change->order_status_change_from).'. ' : '').$by),
            ],
            OrderNotificationType::DeliveryFailed => ["Delivery of order #{$order->order_number} failed", $choose.' '.$by],
            OrderNotificationType::CourierCancelled => ["DoorDash cancelled the delivery of order #{$order->order_number}", ($failed ? 'The order is now Delivery failed. '.$choose : 'The order itself is not cancelled. Book another driver or deliver it yourself.').$reason],
            OrderNotificationType::CourierReturning => $event->delivery?->delivery_status === DeliveryStatus::Returned
                ? ["DoorDash brought order #{$order->order_number} back", ($failed ? 'The order is now Delivery failed. '.$choose : 'Check what happens next with the order.').$reason]
                : ["DoorDash is bringing order #{$order->order_number} back", 'The driver could not deliver it.'.$reason],
            OrderNotificationType::Cancelled => ["Order #{$order->order_number} was cancelled", $by],
            OrderNotificationType::Refunded => ["Order #{$order->order_number} was refunded", Money::format(Money::toCents($order->order_total)).'. '.$by],
        };

        return new self($event->type, $order->order_number, $title, trim($body));
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** What the notifications table's type column says, instead of this class's name. */
    public function databaseType(object $notifiable): string
    {
        return $this->type->value;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['order_number' => $this->orderNumber, 'title' => $this->title, 'body' => $this->body];
    }
}
