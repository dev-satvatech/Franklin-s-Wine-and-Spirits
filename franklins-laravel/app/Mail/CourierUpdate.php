<?php

namespace App\Mail;

use App\Enums\DeliveryStatus;
use App\Enums\EmailTemplate;
use App\Enums\EmailTemplateGroup;
use App\Models\Delivery;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use App\Services\Orders\OrderPresenter;

/** News about a DoorDash driver that doesn't change the order's status: cancelled, bringing the order back, or back. To the customer or the store. */
class CourierUpdate extends TemplateMail
{
    public function __construct(public Delivery $delivery, public DeliveryStatus $status, public bool $forStore = false) {}

    /** null: there is no such email. */
    public static function templateFor(DeliveryStatus $status, bool $forStore = false): ?EmailTemplate
    {
        return match ($status) {
            DeliveryStatus::Cancelled => $forStore ? null : EmailTemplate::OrderCourierCancelled,
            DeliveryStatus::Returning => $forStore ? EmailTemplate::StoreCourierReturning : EmailTemplate::OrderCourierReturning,
            DeliveryStatus::Returned => $forStore ? EmailTemplate::StoreCourierReturned : EmailTemplate::OrderCourierReturned,
            default => null,
        };
    }

    public function template(): EmailTemplate
    {
        return self::templateFor($this->status, $this->forStore);
    }

    protected function values(): EmailValues
    {
        $order = app(OrderPresenter::class)->forEmail($this->delivery->order);
        if ($this->template()->group() === EmailTemplateGroup::Store) {
            return EmailContent::order($order, reason: $this->delivery->delivery_cancel_reason, deliveryId: $this->delivery->delivery_external_delivery_id,
                adminUrl: route('admin.orders.show', $this->delivery->order));
        }

        return EmailContent::order($order, match ($this->status) {
            DeliveryStatus::Cancelled => 'DoorDash delivery cancelled',
            DeliveryStatus::Returning => 'Coming back to our store',
            default => 'Back at our store',
        });
    }
}
