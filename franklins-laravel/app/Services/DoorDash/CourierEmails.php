<?php

namespace App\Services\DoorDash;

use App\Enums\DeliveryStatus;
use App\Enums\DoorDashAction;
use App\Enums\DoorDashLogStatus;
use App\Enums\OrderStatus;
use App\Mail\CourierUpdate;
use App\Models\Delivery;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSender;
use App\Services\Orders\OrderStatusNotifier;
use App\Services\Settings\StoreSettings;

/**
 * The emails about a DoorDash delivery. All are in the DoorDash section of the Emails page. Picked up and delivered are sent as the
 * email about the order's new status, so the customer never gets two about the same thing. Each result is in the DoorDash log.
 */
class CourierEmails
{
    public function __construct(
        private readonly EmailSender $emails,
        private readonly OrderStatusNotifier $orders,
        private readonly StoreSettings $store,
        private readonly DoorDashLogger $log,
    ) {}

    public function send(Delivery $delivery, DeliveryStatus $status): void
    {
        $order = $delivery->order;
        $reached = match ($status) {
            DeliveryStatus::PickedUp => OrderStatus::OutForDelivery,
            DeliveryStatus::Delivered => OrderStatus::Completed,
            default => null,
        };
        if ($reached !== null) {
            // Staff may have moved the order by hand just before. Then its email went out already, or is sent now.
            $change = $order->statusChanges()->where('order_status_change_to', $reached)->get()->last();
            if ($order->order_status === $reached && $change !== null && $change->order_status_change_emailed_at === null) {
                $this->note($delivery, 'the customer', $this->orders->send($change->setRelation('order', $order)));
            }

            return;
        }

        $about = ['order' => $order->order_number, 'delivery' => $delivery->delivery_external_delivery_id];
        // null: DoorDash cancelled, not staff.
        if (CourierUpdate::templateFor($status) && ! ($status === DeliveryStatus::Cancelled && $delivery->delivery_cancel_emails_customer === false)) {
            $this->note($delivery, 'the customer', $this->emails->send($order->order_email, new CourierUpdate($delivery, $status), $about));
        }
        if (CourierUpdate::templateFor($status, forStore: true)) {
            $to = $this->store->orderEmail();
            $to === null
                ? $this->log->about($delivery, DoorDashAction::Email, DoorDashLogStatus::Failed, 'The store was not emailed: no order email address is set on the Settings page.')
                : $this->note($delivery, 'the store', $this->emails->send($to, new CourierUpdate($delivery, $status, forStore: true), $about));
        }
    }

    private function note(Delivery $delivery, string $whom, EmailResult $result): void
    {
        [$status, $words] = match ($result) {
            EmailResult::Sent => [DoorDashLogStatus::Success, "Emailed {$whom}: {$delivery->delivery_status->label()}."],
            EmailResult::Off => [DoorDashLogStatus::Ignored, ucfirst($whom).' was not emailed: this email is switched off on the Emails page.'],
            EmailResult::Failed => [DoorDashLogStatus::Failed, "The email to {$whom} could not be sent. The website’s error log says why."],
        };
        $this->log->about($delivery, DoorDashAction::Email, $status, $words);
    }
}
