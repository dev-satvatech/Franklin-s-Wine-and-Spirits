<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use App\Services\Orders\OrderPresenter;
use InvalidArgumentException;

/** Tells the customer about their order's new status, with the full order details. Never contains the staff's own reason or admin notes. */
class OrderStatusChanged extends TemplateMail
{
    public function __construct(public Order $order, public OrderStatus $status, public bool $deliveryFailed = false) {}

    public function template(): EmailTemplate
    {
        return EmailTemplate::forOrderStatus($this->status, $this->order->order_fulfilment, $this->deliveryFailed, $this->order->order_delivery_method)
            ?? throw new InvalidArgumentException('There is no email about the status '.$this->status->value);
    }

    protected function values(): EmailValues
    {
        return EmailContent::order(app(OrderPresenter::class)->forEmail($this->order), $this->statusLabel(), trackingUrl: $this->trackingUrl());
    }

    /** Where the customer can follow the DoorDash driver who has the order. */
    private function trackingUrl(): ?string
    {
        return $this->status !== OrderStatus::OutForDelivery ? null
            : $this->order->deliveries()->holdingOrder()->latest('delivery_id')->first()?->trackingUrl();
    }

    /** The new status in the words of the email. */
    private function statusLabel(): string
    {
        $delivery = $this->order->order_fulfilment === Fulfilment::Delivery;

        return match (true) {
            $this->deliveryFailed => 'Delivery failed',
            $this->status === OrderStatus::ReadyForPickup && $delivery => 'Packed',
            $this->status === OrderStatus::Completed => $delivery ? 'Delivered' : 'Picked up',
            default => $this->status->label(),
        };
    }
}
