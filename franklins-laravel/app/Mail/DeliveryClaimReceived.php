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
        return new Content(view: 'emails.orders.claim', with: ['rows' => $this->claim->details()]);
    }
}
