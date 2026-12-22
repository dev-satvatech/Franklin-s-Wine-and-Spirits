<?php

namespace App\Services\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\Fulfilment;
use App\Enums\OrderNoteType;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\OrderPresenter;
use App\Services\Orders\OrderWorkflow;
use App\Services\Products\ProductImageResolver;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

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
    ) {}

    /** @return array<string, mixed> */
    public function for(Order $order): array
    {
        $order->load([
            'items.productItem.family' => fn ($q) => $q->with(ProductImageResolver::RELATIONS),
            'addresses', 'payments', 'appliedCoupons', 'deliveries.partner', 'deliveries.events', 'user', 'statusChanges.user', 'staffNotes.user', 'edits.user', 'idCheckedBy',
        ]);
        $details = $this->presenter->details($order);
        $delivery = $order->order_fulfilment === Fulfilment::Delivery;
        $placed = $this->text->local($order->order_placed_at);
        [$start, $due] = $this->window($order, $placed);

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
            'scheduled' => $order->order_scheduled_for !== null,
            'steps' => $this->steps($order, $placed),
            'courier' => $this->courier($order->deliveries->sortByDesc('delivery_id')->first()),
            'method' => $order->order_delivery_method?->value ?? $order->deliveries->sortByDesc('delivery_id')->first()?->partner->delivery_partner_code,
            'canChooseMethod' => OrderWorkflow::canChooseMethod($order),
            'activity' => $this->activity($order),
            'paidAt' => ($paid = $order->payments->sortByDesc('payment_id')->first()?->payment_paid_at) ? $this->text->local($paid)->format('M j, g:i A') : null,
            'canCancel' => OrderWorkflow::canCancel($order),
            'canRefund' => OrderWorkflow::canRefund($order),
            'idChecked' => $order->order_id_checked_at ? implode(' · ', array_filter([$this->staffName($order->idCheckedBy), $this->text->local($order->order_id_checked_at)->format('M j, g:i A')])) : null,
            'phoneHref' => $order->order_phone,
            'person' => $this->person($order),
            'edit' => OrderEditor::canEdit($order) ? $this->form->for($order) : null,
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
            return $chosen
                ? [$chosen, $chosen->addMinutes((int) config('store.delivery.window_minutes', 60))]
                : [$placed, $placed->addMinutes((int) config('store.delivery.lead_minutes', 60))];
        }
        $ready = $chosen ?? $placed->addMinutes((int) config('store.pickup.ready_minutes', 15));

        return [$ready, $ready];
    }

    /**
     * A step's time is when the order reached it. Orders changed before the history existed show no time.
     *
     * @return list<array{label: string, time: string, done: bool, current: bool}>
     */
    private function steps(Order $order, CarbonImmutable $placed): array
    {
        $reached = $order->statusChanges->mapWithKeys(fn ($c) => [$c->order_status_change_to->value => $c->order_status_change_created_at]);
        $steps = OrderWorkflow::steps($order->order_fulfilment);
        $at = array_search($order->order_status, $steps, true);
        $finished = $order->order_status === OrderStatus::Completed;

        return array_map(fn (OrderStatus $step, int $i) => [
            'label' => $step !== OrderStatus::Completed ? OrderStatusView::label($step)
                : ($order->order_fulfilment === Fulfilment::Delivery ? 'Delivered' : 'Picked up'),
            'time' => $i === 0 ? $placed->format('g:i A') : (isset($reached[$step->value]) ? $this->stepTime($reached[$step->value], $placed) : '—'),
            'done' => $at !== false && ($i < $at || $finished),
            'current' => $i === $at && ! $finished,
        ], $steps, array_keys($steps));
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

    /** @return array<string, string|null>|null the latest courier trip, if one was ever requested */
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
                DeliveryStatus::PickedUp => 'Picked up',
                DeliveryStatus::Delivered => 'Delivered',
                DeliveryStatus::Cancelled => 'Cancelled',
                DeliveryStatus::Failed => 'Failed',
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
            if ($name = $this->staffName($change->user)) {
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
            $events->push(['Payment received · '.Money::format(Money::toCents($payment->payment_amount)), $payment->payment_paid_at]);
        }
        foreach ($order->deliveries as $trip) {
            $name = $trip->partner->delivery_partner_name;
            foreach ($trip->events as $event) {
                $events->push([$name.': '.$event->delivery_event_partner_status, $event->delivery_event_occurred_at]);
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
        $orders = Order::query()->toBase()->when(
            $order->user_id,
            fn ($q) => $q->where('user_id', $order->user_id),
            fn ($q) => $q->whereNull('user_id')->where('order_email', $order->order_email),
        );
        $kept = (clone $orders)->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(order_total), 0) AS spent')->first();
        $spent = Money::toCents($kept->spent);

        return [
            'initials' => mb_strtoupper(mb_substr($order->order_first_name, 0, 1).mb_substr($order->order_last_name, 0, 1)),
            'orders' => (clone $orders)->count(),
            'since' => $order->user ? 'Customer since '.$this->text->local($order->user->created_at)->year : 'Guest, no account',
            'spent' => Money::format($spent),
            'average' => $kept->n > 0 ? Money::format((int) round($spent / $kept->n)) : '—',
            'last' => $this->text->local(CarbonImmutable::parse((clone $orders)->max('order_placed_at'), 'UTC'))->format('M j'),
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
