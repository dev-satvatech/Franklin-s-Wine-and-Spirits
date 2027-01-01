<?php

namespace App\Services\Admin\Reports;

use App\Enums\AddressType;
use App\Enums\DeliveryStatus;
use App\Enums\DoorDashEnvironment;
use App\Enums\PaymentStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Services\Admin\OrderText;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * What customers paid for delivery and as a tip against what DoorDash charged, one row per order, by the day its first driver was booked. Only
 * Production. An order with several trips counts the customer's charge once and the cost of every trip.
 */
class DoorDashReport implements ReportSource
{
    public const PER_PAGE = 25;

    /** Delivery::costCents() in SQL. */
    private const COST = "CASE WHEN delivery_status = 'cancelled' AND delivery_picked_up_at IS NULL THEN 0 ELSE COALESCE(delivery_fee_charged, delivery_fee_quoted, 0) + COALESCE(delivery_tax, 0) + COALESCE(delivery_tip, 0) + COALESCE(delivery_return_fee, 0) END";

    private const DRIVER_TIP = "CASE WHEN delivery_status = 'cancelled' AND delivery_picked_up_at IS NULL THEN 0 ELSE COALESCE(delivery_tip, 0) END";

    /** A cancelled or refunded order kept no delivery charge and no tip. */
    private const CHARGE = "CASE WHEN order_status IN ('cancelled', 'refunded') THEN 0 ELSE order_delivery_fee END";

    private const CUSTOMER_TIP = "CASE WHEN order_status IN ('cancelled', 'refunded') THEN 0 ELSE order_tip_amount END";

    /** Column => what to sort by. */
    private const SORTS = ['booked' => 'trips.booked_at', 'charge' => self::CHARGE, 'cost' => 'trips.cost', 'difference' => '('.self::CHARGE.' + '.self::CUSTOMER_TIP.' - trips.cost)', 'order' => 'order_number'];

    public function __construct(private readonly OrderText $text) {}

    public function report(ReportFilters $filters): Report
    {
        $now = $this->totals($filters->period);
        $before = $this->totals($filters->period, previous: true);
        $versus = $filters->period->versus;
        $paid = fn (array $totals) => $totals['charge'] + $totals['customer_tip'];
        $difference = $paid($now) - $now['cost'];

        return new Report(
            cards: [
                ReportCards::count('Orders with DoorDash', $now['orders'], $before['orders'], $versus),
                ReportCards::money('Customers were charged', $paid($now), $paid($before), 'For delivery and tips, in these orders'),
                ReportCards::card('DoorDash charged', Money::format($now['cost']), $now['cost'], $before['cost'], 'Fees, tax, driver tips and returns', upIsGood: null),
                ReportCards::card('Difference', ($difference < 0 ? '−' : '').Money::format(abs($difference)), null, null, $difference < 0 ? 'Paid by the store' : 'Left for the store'),
            ],
            charts: [],
            tables: [$this->table($filters, $this->rows($this->sorted($filters)->paginate(self::PER_PAGE)->withPath(route('admin.reports.show', $filters->report))->appends($filters->query())), $now)],
        );
    }

    public function export(ReportFilters $filters): ReportTable
    {
        return $this->table($filters, $this->sorted($filters)->cursor()->map($this->row(...)), $this->totals($filters->period));
    }

    private function table(ReportFilters $filters, iterable $rows, array $totals): ReportTable
    {
        return new ReportTable(
            title: 'DoorDash by order',
            columns: [
                'order' => ['label' => 'Order', 'type' => 'text', 'sort' => true],
                'booked' => ['label' => 'Booked', 'type' => 'text', 'sort' => true],
                'customer' => ['label' => 'Customer', 'type' => 'text'],
                'address' => ['label' => 'Delivered to', 'type' => 'text'],
                'status' => ['label' => 'Delivery', 'type' => 'text'],
                'delivered' => ['label' => 'Delivered', 'type' => 'text'],
                'payment' => ['label' => 'Payment', 'type' => 'text'],
                'charge' => ['label' => 'Customer charge', 'type' => 'money', 'sort' => true],
                'customer_tip' => ['label' => 'Customer tip', 'type' => 'money'],
                'driver_tip' => ['label' => 'Driver tip', 'type' => 'money'],
                'cost' => ['label' => 'DoorDash cost', 'type' => 'money', 'sort' => true],
                'difference' => ['label' => 'Difference', 'type' => 'money', 'sort' => true],
            ],
            rows: $rows,
            totals: array_diff_key($totals, ['orders' => 0]) + ['difference' => $totals['charge'] + $totals['customer_tip'] - $totals['cost']],
            empty: 'Nothing in this period: no DoorDash driver was booked.',
            sort: $this->sort($filters),
            ascending: $filters->ascending,
            note: 'The DoorDash cost includes the driver tip. The difference is the customer’s charge and tip, minus that cost. Costs are what DoorDash reported when a driver was booked. Fees for returned orders are estimated at '.round(config('doordash.return_fee_rate') * 100).'% of the delivery fee and marked “estimated”. Compare with the DoorDash invoice. Sandbox tests are not included.',
        );
    }

    /** @return array{orders: int, charge: int, customer_tip: int, driver_tip: int, cost: int} */
    private function totals(ReportPeriod $period, bool $previous = false): array
    {
        $row = $this->orders($period, $previous)->selectRaw('COUNT(*) AS orders, SUM('.self::CHARGE.') AS charge, SUM('.self::CUSTOMER_TIP.') AS customer_tip, SUM(trips.driver_tip) AS driver_tip, SUM(trips.cost) AS cost')->first();

        return ['orders' => (int) $row->orders, 'charge' => Money::toCents($row->charge), 'customer_tip' => Money::toCents($row->customer_tip), 'driver_tip' => Money::toCents($row->driver_tip), 'cost' => Money::toCents($row->cost)];
    }

    /** Orders joined with the sums of their trips. */
    private function orders(ReportPeriod $period, bool $previous = false): Builder
    {
        $trips = Delivery::query()->toBase()
            ->where('delivery_environment', DoorDashEnvironment::Production->value)
            // Not a rate, a booking that failed, or one nobody knows about yet.
            ->whereNotIn('delivery_status', [DeliveryStatus::Quoted->value, DeliveryStatus::Booking->value, DeliveryStatus::Failed->value])
            ->groupBy('order_id')
            ->selectRaw('order_id, MIN(delivery_booked_at) AS booked_at, MAX(delivery_id) AS last_id, COUNT(*) AS trips, SUM('.self::COST.') AS cost, SUM('.self::DRIVER_TIP.') AS driver_tip, SUM(COALESCE(delivery_return_fee, 0)) AS return_fee');

        return Order::query()->toBase()->joinSub($trips, 'trips', 'trips.order_id', '=', 'orders.order_id')
            ->where('trips.booked_at', '>=', $previous ? $period->previousFirst->utc() : $period->start())
            ->where('trips.booked_at', '<', $previous ? $period->previousUntil->utc() : $period->end());
    }

    private function sort(ReportFilters $filters): string
    {
        return array_key_exists($filters->sort, self::SORTS) ? $filters->sort : 'booked';
    }

    private function sorted(ReportFilters $filters): Builder
    {
        return $this->orders($filters->period)
            ->join('deliveries AS last', 'last.delivery_id', '=', 'trips.last_id')
            ->leftJoin('order_addresses AS address', fn ($join) => $join->on('address.order_id', '=', 'orders.order_id')->where('address.order_address_type', AddressType::Shipping->value))
            ->selectRaw('orders.order_id, order_number, order_first_name, order_last_name, orders.user_id, order_status, '.self::CHARGE.' AS charge, '.self::CUSTOMER_TIP.' AS customer_tip, trips.driver_tip, trips.cost, trips.booked_at, trips.trips, trips.return_fee,'
                .' last.delivery_id, last.delivery_status, last.delivery_delivered_at, order_address_line_1, order_address_line_2, order_address_city, order_address_state, order_address_postal_code,'
                .' (SELECT payment_status FROM payments WHERE payments.order_id = orders.order_id ORDER BY payment_id DESC LIMIT 1) AS payment_status')
            ->orderByRaw(self::SORTS[$this->sort($filters)].($filters->ascending ? ' ASC' : ' DESC'))
            ->orderByDesc('orders.order_id');
    }

    private function rows($page)
    {
        return $page->through($this->row(...));
    }

    /** @return array<string, mixed> */
    private function row(object $row): array
    {
        $time = fn (?string $at) => $at ? $this->text->local(CarbonImmutable::parse($at, 'UTC'))->format('M j, Y g:i A') : null;
        [$charge, $tip, $cost] = [Money::toCents($row->charge), Money::toCents($row->customer_tip), Money::toCents($row->cost)];
        $notes = array_filter([$row->trips > 1 ? $row->trips.' trips' : null, $row->return_fee > 0 ? 'return fee estimated' : null]);
        $order = ['order' => $row->order_number];

        return [
            'order' => '#'.$row->order_number,
            'booked' => $time($row->booked_at),
            'customer' => trim($row->order_first_name.' '.$row->order_last_name),
            'address' => implode(', ', array_filter([$row->order_address_line_1, $row->order_address_line_2, $row->order_address_city, trim($row->order_address_state.' '.$row->order_address_postal_code)])),
            'status' => DeliveryStatus::from($row->delivery_status)->label().($notes ? ' ('.implode(', ', $notes).')' : ''),
            'delivered' => $time($row->delivery_delivered_at),
            'payment' => match (PaymentStatus::tryFrom((string) $row->payment_status)) {
                PaymentStatus::Paid => 'Received',
                PaymentStatus::Refunded => 'Refunded',
                PaymentStatus::Voided => 'Voided',
                default => 'Not received',
            },
            'charge' => $charge,
            'customer_tip' => $tip,
            'driver_tip' => Money::toCents($row->driver_tip),
            'cost' => $cost,
            'difference' => $charge + $tip - $cost,
            'urls' => array_filter([
                'order' => Gate::allows('orders.view') ? route('admin.orders.show', $order) : null,
                'customer' => ! Gate::allows('customers.view') ? null : ($row->user_id ? route('admin.customers.show', $row->user_id) : route('admin.customers.guest', $order)),
                'status' => Gate::allows('doordash.view') ? route('admin.doordash.show', $row->delivery_id) : null,
            ]),
        ];
    }
}
