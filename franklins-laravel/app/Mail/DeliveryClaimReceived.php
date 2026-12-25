<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Models\DeliveryClaim;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use Illuminate\Mail\Mailables\Address;

/** New delivery or shipping claim, sent to the store. Replying to it writes to the customer. */
class DeliveryClaimReceived extends TemplateMail
{
    public function __construct(public DeliveryClaim $claim) {}

    public function template(): EmailTemplate
    {
        return EmailTemplate::StoreNewClaim;
    }

    protected function answerTo(): Address
    {
        return new Address($this->claim->delivery_claim_email, $this->claim->delivery_claim_name);
    }

    protected function values(): EmailValues
    {
        $c = $this->claim;

        return EmailContent::inquiry([
            'customer_name' => $c->delivery_claim_name,
            'customer_email' => $c->delivery_claim_email,
            'customer_phone' => (string) $c->delivery_claim_phone,
            'claim_method' => strtolower($c->delivery_claim_method),
            'order_number' => (string) $c->delivery_claim_order_number,
        ], $c->details(), $c->message());
    }
}
