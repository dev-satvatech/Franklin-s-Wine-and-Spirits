<?php

namespace App\Services\Admin;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;

/** A DoorDash delivery in the words the Admin Panel uses, for the order page and the DoorDash page. */
class DoorDashText
{
    public function __construct(private readonly OrderText $text) {}

    /** @return array<string, mixed> */
    public function trip(Delivery $delivery): array
    {
        $fee = $delivery->feeCents();
        $tax = Money::toCents($delivery->delivery_tax);
        $return = Money::toCents($delivery->delivery_return_fee);
        $customer = Money::toCents($delivery->order->order_delivery_fee);
        $customerTip = Money::toCents($delivery->order->order_tip_amount);
        // A rate has no tip yet: staff start from what the customer left.
        $rate = $delivery->delivery_status === DeliveryStatus::Quoted;
        $tip = $rate ? $customerTip : Money::toCents($delivery->delivery_tip);
        $cost = $delivery->costCents() + ($rate ? $tip : 0);
        $difference = $customer + $customerTip - $cost;

        return [
            'id' => $delivery->getKey(),
            'externalId' => $delivery->delivery_external_delivery_id,
            'sandbox' => $delivery->isSandbox(),
            'environment' => $delivery->delivery_environment->label(),
            'status' => $delivery->delivery_status,
            'active' => $delivery->delivery_status->isActive(),
            'canCancel' => in_array($delivery->delivery_status, [DeliveryStatus::Requested, DeliveryStatus::Assigned], true),
            'reason' => $delivery->delivery_cancel_reason,
            'trackUrl' => $delivery->trackingUrl(),
            'support' => $delivery->delivery_support_reference,
            'dasher' => $delivery->delivery_dasher_name,
            'fee' => Money::format($fee),
            'tax' => $tax > 0 ? Money::format($tax) : null,
            'returnFee' => $return > 0 ? Money::format($return) : null,
            'tip' => $tip > 0 ? Money::format($tip) : null,
            'tipTyped' => Money::toDecimal($tip),
            'customerTip' => Money::format($customerTip),
            // For the order page, which adds the tip up while it is typed.
            'cents' => ['withoutTip' => $cost - $tip, 'customer' => $customer + $customerTip, 'customerTip' => $customerTip],
            'cost' => Money::format($cost),
            'customerFee' => $customer > 0 ? Money::format($customer) : 'Free',
            'difference' => ($difference < 0 ? '−' : '').Money::format(abs($difference)),
            'pickupEta' => $this->time($delivery->delivery_pickup_eta),
            'dropoffEta' => $this->time($delivery->delivery_dropoff_eta),
            'pickedUp' => $this->time($delivery->delivery_picked_up_at),
            'delivered' => $this->time($delivery->delivery_delivered_at),
            'booked' => $this->time($delivery->delivery_booked_at),
            'bookedBy' => $delivery->bookedBy?->fullName(),
            'expiresIn' => $delivery->delivery_quote_expires_at ? max(0, (int) now()->diffInSeconds($delivery->delivery_quote_expires_at)) : 0,
            'url' => Gate::allows('doordash.view') ? route('admin.doordash.show', $delivery) : null,
        ];
    }

    public function time(?CarbonInterface $time): ?string
    {
        return $time ? $this->text->local($time)->format($this->text->local($time)->isToday() ? 'g:i A' : 'M j, g:i A') : null;
    }
}
