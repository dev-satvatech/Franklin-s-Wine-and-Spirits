<?php

namespace App\Mail;

use App\Models\DeliveryClaim;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** New delivery or shipping claim, sent to the store. Replying to it writes to the customer. */
class DeliveryClaimReceived extends Mailable
{
    public function __construct(public DeliveryClaim $claim) {}

    public function envelope(): Envelope
    {
        $c = $this->claim;

        return new Envelope(
            replyTo: [new Address($c->delivery_claim_email, $c->delivery_claim_name)],
            subject: 'New '.strtolower($c->delivery_claim_method).' claim: order '.$c->delivery_claim_order_number,
        );
    }

    public function content(): Content
    {
        $c = $this->claim;

        return new Content(
            view: 'emails.orders.claim',
            with: ['rows' => array_filter([
                'Full Name' => $c->delivery_claim_name,
                'Email Address' => $c->delivery_claim_email,
                'Phone Number' => $c->delivery_claim_phone,
                'Order Number' => $c->delivery_claim_order_number,
                'Delivery Address' => $c->delivery_claim_address,
                'Delivery or Shipping' => $c->delivery_claim_method,
                'Claim Type' => $c->delivery_claim_type,
                'How can we make it right?' => $c->delivery_claim_wants,
            ])],
        );
    }
}
