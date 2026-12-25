<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Models\Order;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use App\Services\Orders\OrderPresenter;

/**
 * Order confirmation to the customer, or (forStore) the new-order email to the store. inAccount: a guest order
 * that was added to the account this email already has.
 */
class OrderPlaced extends TemplateMail
{
    public function __construct(public Order $order, public bool $forStore = false, public bool $inAccount = false) {}

    public function template(): EmailTemplate
    {
        return $this->forStore ? EmailTemplate::StoreNewOrder : EmailTemplate::OrderConfirmation;
    }

    protected function values(): EmailValues
    {
        return EmailContent::order(app(OrderPresenter::class)->forEmail($this->order), inAccount: $this->inAccount);
    }
}
