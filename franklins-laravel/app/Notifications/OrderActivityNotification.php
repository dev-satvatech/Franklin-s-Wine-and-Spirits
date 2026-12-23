<?php

namespace App\Notifications;

use App\Enums\Fulfilment;
use App\Enums\OrderNotificationType;
use App\Events\OrderActivity;
use App\Services\Admin\OrderStatusView;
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
        $by = $event->staff ? 'By '.$event->staff->fullName().'.' : '';
        $change = $event->change;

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
            OrderNotificationType::DeliveryFailed => ["Delivery of order #{$order->order_number} failed", 'It is back to Ready for pickup. '.$by],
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
