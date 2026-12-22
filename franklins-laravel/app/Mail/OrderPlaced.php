<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderPresenter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Order confirmation to the customer, or (forStore) the new-order email to the store. inAccount: a guest order
 * that was added to the account this email already has. Until the client's
 * SMTP details are set (P076), MAIL_MAILER=log writes these to storage/logs instead of sending them.
 */
class OrderPlaced extends Mailable
{
    public function __construct(public Order $order, public bool $forStore = false, public bool $inAccount = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->forStore
                ? 'New web order #'.$this->order->order_number.' ('.$this->order->order_fulfilment->value.')'
                : 'Your order #'.$this->order->order_number.' at '.config('store.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.placed',
            with: ['o' => app(OrderPresenter::class)->present($this->order), 'order' => $this->order, 'forStore' => $this->forStore, 'inAccount' => $this->inAccount],
        );
    }
}
