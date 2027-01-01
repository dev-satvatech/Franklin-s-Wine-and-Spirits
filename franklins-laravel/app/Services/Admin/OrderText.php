<?php

namespace App\Services\Admin;

use App\Enums\DeliveryMethod;
use App\Enums\Fulfilment;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Orders\OrderWorkflow;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;

/** An order in the words the Admin Panel uses: the parts the list, the dashboard and the order page share. */
class OrderText
{
    /** @return array<string, mixed> */
    public function row(Order $order): array
    {
        $delivery = $order->order_fulfilment === Fulfilment::Delivery;

        return [
            'number' => $order->order_number,
            'url' => route('admin.orders.show', $order),
            'placed' => $this->ago($order->order_placed_at),
            'delivery' => $delivery,
            'deliveryMethod' => $order->order_delivery_method,
            'town' => $delivery ? $order->shippingAddress()?->order_address_city : 'In store',
            'customer' => trim($order->order_first_name.' '.$order->order_last_name),
            'email' => $order->order_email,
            'phone' => $this->phone($order->order_phone),
            'payment' => $this->payment($order),
            'status' => $order->order_status,
            'next' => $next = Gate::allows('orders.process') ? OrderWorkflow::next($order->order_status, $order->order_fulfilment) : null,
            'nextAction' => $next ? OrderStatusView::action($next, $order->order_fulfilment) : null,
            'total' => Money::format(Money::toCents($order->order_total)),
        ];
    }

    /**
     * Placing an order is not paying for it: it is due until its payment is marked paid.
     *
     * @return array{state: string, label: string, pill: string, css: string}
     */
    public function payment(Order $order): array
    {
        $status = $order->payments->sortByDesc('payment_id')->first()?->payment_status;

        return match ($status) {
            PaymentStatus::Paid => ['state' => 'Paid', 'label' => 'Paid', 'pill' => 'success', 'css' => 'paid'],
            PaymentStatus::Voided => ['state' => 'Voided', 'label' => 'Voided', 'pill' => 'danger', 'css' => 'refunded'],
            PaymentStatus::Refunded => ['state' => 'Refunded', 'label' => 'Refunded', 'pill' => 'danger', 'css' => 'refunded'],
            default => ['state' => 'Due', 'label' => match (true) {
                $order->order_fulfilment !== Fulfilment::Delivery => 'Pay at pickup',
                $order->order_delivery_method === DeliveryMethod::DoorDash => 'Pay the store', // its drivers take no money
                default => 'Pay at door',
            }, 'pill' => 'neutral', 'css' => 'due'],
        };
    }

    /** "2 min ago" for today's orders, "12/2/26 2:59 PM" for older ones (store time). */
    public function ago(CarbonInterface $time): string
    {
        $time = $this->local($time);
        $now = CarbonImmutable::now($time->timezone);
        $minutes = (int) $time->diffInMinutes($now);

        return match (true) {
            ! $time->isSameDay($now) => $time->format('n/j/y g:i A'),
            $minutes < 1 => 'Just now',
            $minutes < 60 => $minutes.' min ago',
            default => intdiv($minutes, 60).' hr ago',
        };
    }

    public function local(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone(StoreSettings::timezone());
    }

    /** "+16155550142" => "(615) 555-0142"; anything else as it is. */
    public function phone(string $phone): string
    {
        return preg_replace('/^(?:\+?1)?(\d{3})(\d{3})(\d{4})$/', '($1) $2-$3', $phone);
    }
}
