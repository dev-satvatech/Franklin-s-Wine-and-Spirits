<?php

namespace App\Mail;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Orders\OrderPresenter;
use App\Services\Settings\StoreDetails;
use App\Support\Money;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the customer about their order's new status, with the full order details. Never contains the staff's own reason or admin notes. */
class OrderStatusChanged extends Mailable
{
    public function __construct(public Order $order, public OrderStatus $status, public bool $deliveryFailed = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Order #'.$this->order->order_number.': '.$this->heading());
    }

    public function content(): Content
    {
        $o = app(OrderPresenter::class)->forEmail($this->order);
        $total = Money::format(Money::toCents($this->order->order_total));
        $handover = $this->status === OrderStatus::OutForDelivery || ($this->status === OrderStatus::ReadyForPickup && ! $this->isDelivery());

        return new Content(view: 'emails.orders.status', with: [
            'o' => $o,
            'statusLabel' => $this->statusLabel(),
            'heading' => $this->heading(),
            'text' => $this->sentence($total),
            'pay' => $handover && $this->order->payments->contains('payment_status', PaymentStatus::Pending) ? $total : null,
            'handover' => $handover,
            'delivery' => $this->isDelivery(),
        ]);
    }

    private function isDelivery(): bool
    {
        return $this->order->order_fulfilment === Fulfilment::Delivery;
    }

    /** The new status in the words of heading(). */
    private function statusLabel(): string
    {
        return match (true) {
            $this->deliveryFailed => 'Delivery failed',
            $this->status === OrderStatus::ReadyForPickup && $this->isDelivery() => 'Packed',
            $this->status === OrderStatus::Completed => $this->isDelivery() ? 'Delivered' : 'Picked up',
            default => $this->status->label(),
        };
    }

    private function heading(): string
    {
        if ($this->deliveryFailed) {
            return 'we could not deliver your order';
        }

        return match ($this->status) {
            OrderStatus::Received => 'we have your order',
            OrderStatus::BeingPacked => 'we’re packing your order',
            OrderStatus::ReadyForPickup => $this->isDelivery() ? 'your order is packed' : 'your order is ready for pickup',
            OrderStatus::OutForDelivery => 'your order is on its way',
            OrderStatus::Completed => $this->isDelivery() ? 'your order was delivered' : 'your order was picked up',
            OrderStatus::Cancelled => 'your order was cancelled',
            OrderStatus::Refunded => 'your order was refunded',
        };
    }

    private function sentence(string $total): string
    {
        if ($this->deliveryFailed) {
            return 'It is back at our store. Please call us to arrange what happens next.';
        }

        return match ($this->status) {
            OrderStatus::Received => 'We will start on it soon.',
            OrderStatus::BeingPacked => 'We have accepted your order and are getting it ready.',
            OrderStatus::ReadyForPickup => $this->isDelivery()
                ? 'It is waiting for the driver to collect it.'
                : 'Pick it up at '.config('store.name').', '.app(StoreDetails::class)->all()['address'].'.',
            OrderStatus::OutForDelivery => 'The driver has your order.',
            OrderStatus::Completed => 'Thank you for shopping with us.',
            OrderStatus::Cancelled => 'Nothing more will happen with this order.',
            OrderStatus::Refunded => 'We refunded the full amount of '.$total.'.',
        };
    }
}
