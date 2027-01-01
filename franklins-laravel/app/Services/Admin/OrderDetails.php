<?php

namespace App\Services\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\DoorDashEnvironment;
use App\Enums\Fulfilment;
use App\Enums\OrderNoteType;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\DoorDash\DoorDashBooking;
use App\Services\DoorDash\DoorDashRequest;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\DoorDash\DoorDashWords;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\OrderPresenter;
use App\Services\Orders\OrderWorkflow;
use App\Services\Orders\TipCalculator;
use App\Services\Products\ProductImageResolver;
use App\Services\Settings\DeliveryRules;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;

/**
 * Everything on the Admin Panel's order page. Amounts, items, addresses and promo codes come from the same
 * presenter as the customer's order page, so staff and customer always see the same numbers.
 */
class OrderDetails
{
    public function __construct(
        private readonly OrderText $text,
        private readonly OrderPresenter $presenter,
        private readonly OrderEditForm $form,
        private readonly CustomerHistory $history,
        private readonly DoorDashText $doorDash,
        private readonly DoorDashBooking $booking,
        private readonly DoorDashSettings $doorDashSettings,
        private readonly TipCalculator $tips,
    ) {}

    /** Also what the signed-in person may do with it now. @return array<string, mixed> */
    public function for(Order $order): array
    {
        $order->load([
            'items.department', 'items.productItem.family' => fn ($q) => $q->with(ProductImageResolver::RELATIONS),
            'addresses', 'payments', 'appliedCoupons', 'deliveries.partner', 'deliveries.events', 'deliveries.bookedBy', 'payments.recordedBy', 'user', 'statusChanges.user', 'staffNotes.user', 'edits.user', 'idCheckedBy',
        ]);
        $details = $this->presenter->details($order);
        $delivery = $order->order_fulfilment === Fulfilment::Delivery;
        $placed = $this->text->local($order->order_placed_at);
        [$start, $due] = $this->window($order, $placed);
        // A Sandbox trip on the live website is only a test, and a rate is no trip.
        $trips = $order->deliveries->sortByDesc('delivery_id')->filter(fn (Delivery $trip) => $trip->delivery_environment === null || ($trip->delivery_environment->changesOrders() && $trip->delivery_booked_at !== null));
        $driver = $trips->contains(fn (Delivery $trip) => $trip->delivery_environment !== null && $trip->delivery_status->isActive());

        foreach ($order->items->values() as $i => $item) {
            $details['items'][$i] += ['id' => $item->getKey(), 'productId' => $item->product_item_id, 'cents' => Money::toCents($item->order_item_unit_price), 'upc' => $item->order_item_gtin, 'posId' => $item->order_item_bottlepos_id];
        }

        return $this->text->row($order) + [
            'items' => $details['items'],
            'units' => $details['itemCount'],
            'subtotal' => $details['subtotal'],
            'promos' => $details['promos'],
            'fee' => $details['fee'],
            'tax' => $details['tax'],
            'taxRate' => $details['taxRate'],
            'tip' => $details['tip'],
            'address' => $details['shipping'],
            'mapUrl' => $this->mapUrl($order),
            'billing' => $details['billing'],
            'billingSame' => $order->order_billing_same_as_shipping,
            'notes' => array_values(array_filter([$order->order_notes, $details['instructions']])),
            'placedAt' => $placed->format('M j, Y \a\t g:i A'),
            'placedShort' => $placed->format('M j, g:i A'),
            'dueAt' => $due->isSameDay($placed) ? $due->format('g:i A') : $due->format('M j, g:i A'),
            'dueShort' => $due->format('M j, g:i A'),
            'window' => ($start->isToday() ? 'Today' : $start->format('D, M j')).', '
                .($delivery ? $start->format('g:i').' – '.$due->format('g:i A') : $due->format('g:i A')),
            'within' => DeliveryRules::duration(DeliveryRules::minutesOf($order)),
            'scheduled' => $order->order_scheduled_for !== null,
            'steps' => $this->steps($order, $placed),
            'courier' => $this->courier($order->deliveries->whereNull('delivery_environment')->sortByDesc('delivery_id')->first()),
            'doordash' => $delivery ? $this->doorDash($order) : null,
            'driverBooked' => $driver,
            'driverReturned' => $trips->first()?->delivery_environment !== null && $trips->first()->delivery_status === DeliveryStatus::Returned,
            'deliveredByDoorDash' => $order->statusChanges->contains(fn ($c) => $c->order_status_change_to === OrderStatus::Completed && $c->order_status_change_source === OrderWorkflow::DOORDASH),
            'hasAlcohol' => DoorDashRequest::hasAlcohol($order),
            'method' => $order->order_delivery_method?->value ?? $trips->first()?->partner->delivery_partner_code,
            'canChooseMethod' => Gate::allows('orders.process') && OrderWorkflow::canChooseMethod($order) && ! $driver,
            'activity' => $this->activity($order),
            'paidAt' => ($paid = $order->payments->sortByDesc('payment_id')->first()?->payment_paid_at) ? $this->text->local($paid)->format('M j, g:i A') : null,
            'canFail' => Gate::allows('orders.process') && OrderWorkflow::canFail($order),
            'canSendAgain' => Gate::allows('orders.process') && OrderWorkflow::canSendAgain($order),
            'failed' => $order->order_status === OrderStatus::DeliveryFailed ? $this->failure($order) : null,
            'canCancel' => OrderWorkflow::canCancel($order) && ! $driver,
            'canRefund' => OrderWorkflow::canRefund($order),
            'idChecked' => $order->order_id_checked_at ? implode(' · ', array_filter([$this->staffName($order->idCheckedBy), $this->text->local($order->order_id_checked_at)->format('M j, g:i A')])) : null,
            'phoneHref' => $order->order_phone,
            'person' => $this->person($order),
            'edit' => Gate::allows('orders.edit') && OrderEditor::canEdit($order) ? $this->form->for($order) : null,
        ];
    }

    /**
     * When the order is wanted: the chosen time, or counted from when it was placed for "as soon as possible".
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} start of the window and due time (the same for pickup)
     */
    private function window(Order $order, CarbonImmutable $placed): array
    {
        $chosen = $order->order_scheduled_for ? $this->text->local($order->order_scheduled_for) : null;

        if ($order->order_fulfilment === Fulfilment::Delivery) {
            $start = $chosen ?? $placed;

            return [$start, $start->addMinutes(DeliveryRules::minutesOf($order))];
        }
        $ready = $chosen ?? $placed->addMinutes((int) config('store.pickup.ready_minutes', 15));

        return [$ready, $ready];
    }

    /**
     * A step's time is when the order reached it. Orders changed before the history existed show no time, and neither do
     * steps still to come (an order that is sent again was out for delivery once already). A failed delivery takes the place of Out for delivery.
     *
     * @return list<array{label: string, time: string, done: bool, current: bool}>
     */
    private function steps(Order $order, CarbonImmutable $placed): array
    {
        $reached = $order->statusChanges->mapWithKeys(fn ($c) => [$c->order_status_change_to->value => $c->order_status_change_created_at]);
        $steps = OrderWorkflow::steps($order->order_fulfilment);
        if ($order->order_status === OrderStatus::DeliveryFailed) {
            $steps = array_map(fn (OrderStatus $step) => $step === OrderStatus::OutForDelivery ? OrderStatus::DeliveryFailed : $step, $steps);
        }
        $at = array_search($order->order_status, $steps, true);
        $finished = $order->order_status === OrderStatus::Completed;

        return array_map(fn (OrderStatus $step, int $i) => [
            'label' => $step !== OrderStatus::Completed ? OrderStatusView::label($step)
                : ($order->order_fulfilment === Fulfilment::Delivery ? 'Delivered' : 'Picked up'),
            'time' => $i === 0 ? $placed->format('g:i A') : (isset($reached[$step->value]) && ($at === false || $i <= $at) ? $this->stepTime($reached[$step->value], $placed) : '—'),
            'done' => $at !== false && ($i < $at || $finished),
            'current' => $i === $at && ! $finished,
        ], $steps, array_keys($steps));
    }

    /** @return array{reason: string|null, by: string|null, time: string|null} why and when the delivery failed */
    private function failure(Order $order): array
    {
        $change = $order->statusChanges->where('order_status_change_to', OrderStatus::DeliveryFailed)->sortBy('order_status_change_id')->last();

        return [
            'reason' => $change?->order_status_change_note,
            'by' => $change?->order_status_change_source === OrderWorkflow::DOORDASH ? 'DoorDash' : $this->staffName($change?->user),
            'time' => $change ? $this->text->local($change->order_status_change_created_at)->format('M j, g:i A') : null,
        ];
    }

    private function stepTime(CarbonInterface $at, CarbonImmutable $placed): string
    {
        $at = $this->text->local($at);

        return $at->format($at->isSameDay($placed) ? 'g:i A' : 'M j, g:i A');
    }

    private function staffName(?User $user): ?string
    {
        return $user ? trim($user->user_first_name.' '.$user->user_last_name) : null;
    }

    /**
     * The DoorDash part of the Delivery card: a rate that can be booked, the latest trip, or the button to ask for a rate.
     *
     * @return array<string, mixed>|null null: nothing to show
     */
    private function doorDash(Order $order): ?array
    {
        $booked = $order->deliveries->whereNotNull('delivery_environment')->sortByDesc('delivery_id');
        $trip = $booked->first(fn (Delivery $d) => $d->delivery_status !== DeliveryStatus::Quoted);
        $environment = $this->doorDashSettings->environment();
        $mayBook = Gate::allows('doordash.book') && $this->doorDashSettings->enabled() && OrderWorkflow::canChooseMethod($order)
            && ! $booked->contains(fn (Delivery $d) => $d->delivery_environment === $environment && $d->delivery_status->isActive());
        $rate = $mayBook ? $booked->first(fn (Delivery $d) => $d->isOpenQuote() && $d->delivery_environment === $environment) : null;
        if (! $mayBook && $trip === null) {
            return null;
        }

        return [
            'canBook' => $mayBook,
            'problem' => $mayBook && $rate === null ? $this->booking->problem($order) : null,
            'rate' => $rate ? $this->doorDash->trip($rate->setRelation('order', $order)) : null,
            'trip' => $trip ? $this->doorDash->trip($trip->setRelation('order', $order)) : null,
            'sandbox' => $environment === DoorDashEnvironment::Sandbox,
            'unpaid' => OrderWorkflow::canRecordPayment($order),
            'maxTip' => $this->tips->maxCents(),
            'tipMessage' => $this->tips->customMessage(),
        ];
    }

    /** @return array<string, string|null>|null the latest trip of a courier that was not booked from here, if there is one */
    private function courier(?Delivery $trip): ?array
    {
        if ($trip === null) {
            return null;
        }
        $time = fn ($at) => $at ? $this->text->local($at)->format('g:i A') : '—';
        $fee = $trip->delivery_fee_charged ?? $trip->delivery_fee_quoted;
        $url = (string) $trip->delivery_tracking_url;

        return [
            'code' => $trip->partner->delivery_partner_code,
            'name' => $trip->partner->delivery_partner_name,
            'status' => match ($trip->delivery_status) {
                DeliveryStatus::Requested => 'Courier requested',
                DeliveryStatus::Assigned => 'Courier assigned',
                DeliveryStatus::Failed => 'Failed',
                default => $trip->delivery_status->label(),
            },
            'trackUrl' => preg_match('#^https?://#i', $url) ? $url : null,
            'pickupEta' => $time($trip->delivery_pickup_eta),
            'dropoffEta' => $time($trip->delivery_dropoff_eta),
            'fee' => $fee !== null ? Money::format(Money::toCents($fee)) : '—',
        ];
    }

    /**
     * What the database knows happened, newest first.
     *
     * @return list<array{text: string, time: string, note: OrderNoteType|null}>
     */
    private function activity(Order $order): array
    {
        $events = collect([['Order placed on website', $order->order_placed_at]]);

        foreach ($order->statusChanges as $change) {
            $text = OrderStatusView::label($change->order_status_change_to);
            if ($change->order_status_change_source === OrderWorkflow::DOORDASH) {
                $text .= ' by DoorDash';
            } elseif ($name = $this->staffName($change->user)) {
                $text .= ' by '.$name;
            }
            $text .= $change->order_status_change_note ? ' · '.$change->order_status_change_note : '';
            $events->push([$text.($change->order_status_change_emailed_at ? ' · Customer emailed' : ''), $change->order_status_change_created_at]);
        }
        foreach ($order->edits as $edit) {
            $name = $this->staffName($edit->user);
            $events->push(['Order edited'.($name ? ' by '.$name : '').' · '.implode(' · ', $edit->order_edit_changes), $edit->order_edit_created_at]);
        }
        foreach ($order->staffNotes as $note) {
            $events->push([$note->order_staff_note_body, $note->order_staff_note_created_at, $note->order_staff_note_type, $this->staffName($note->user)]);
        }
        foreach ($order->payments as $payment) {
            $name = $this->staffName($payment->recordedBy);
            $events->push(['Payment received'.($name ? ' by '.$name : '').' · '.Money::format(Money::toCents($payment->payment_amount)), $payment->payment_paid_at]);
        }
        foreach ($order->deliveries as $trip) {
            $name = $trip->partner->delivery_partner_name;
            $test = $trip->isSandbox() ? ' (Sandbox)' : '';
            if ($trip->delivery_booked_at && ! in_array($trip->delivery_status, [DeliveryStatus::Booking, DeliveryStatus::Failed], true)) {
                $by = $this->staffName($trip->bookedBy);
                $events->push([$name.$test.': driver booked'.($by ? ' by '.$by : '').' · '.Money::format($trip->feeCents() + Money::toCents($trip->delivery_tax) + Money::toCents($trip->delivery_tip)).(Money::toCents($trip->delivery_tip) > 0 ? ' with a tip of '.Money::format(Money::toCents($trip->delivery_tip)) : ''), $trip->delivery_booked_at]);
            }
            foreach ($trip->events as $event) {
                $events->push([$name.$test.': '.($trip->delivery_environment ? DoorDashWords::status($event->delivery_event_partner_status) : $event->delivery_event_partner_status), $event->delivery_event_occurred_at]);
            }
        }

        return $events->filter(fn (array $e) => $e[1] !== null)
            ->reverse()->sortByDesc(fn (array $e) => $e[1]->getTimestamp())
            ->map(fn (array $e) => ['text' => $e[0], 'time' => implode(' · ', array_filter([$e[3] ?? null, $this->text->local($e[1])->format('M j, g:i A')])), 'note' => $e[2] ?? null])
            ->values()->all();
    }

    /** @return array<string, mixed> the customer's history: by account, or by email address without one */
    private function person(Order $order): array
    {
        return $this->history->figures($order->user_id, $order->order_email) + [
            'initials' => $this->history->initials($order->order_first_name, $order->order_last_name),
            'since' => $this->history->since($order->user),
            'url' => $order->user_id
                ? route('admin.customers.show', ['user' => $order->user_id, 'order' => $order->order_number])
                : route('admin.customers.guest', $order),
        ];
    }

    private function mapUrl(Order $order): ?string
    {
        $address = $order->shippingAddress();

        return $address === null ? null : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(', ', [
            $address->order_address_line_1,
            $address->order_address_city,
            $address->order_address_state.' '.$address->order_address_postal_code,
        ]));
    }
}
