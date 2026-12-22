<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Models\User;

/**
 * "Next Status" for several orders: each one moves its own single step forward, by OrderWorkflow's rules. An order that
 * can't move is left as it is and never stops the others.
 */
class OrderBulkAdvance
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly OrderStatusNotifier $notifier,
    ) {}

    /**
     * @param  array<int, OrderStatus>  $shown  order number => the status staff saw, so an order that someone else moved
     *                                          meanwhile doesn't move twice
     * @return array{changed: list<OrderStatusChange>, skipped: array<string, list<int>>} skipped: reason => order numbers
     */
    public function run(array $shown, User $staff): array
    {
        $orders = Order::query()->whereIn('order_number', array_keys($shown))->get()->keyBy('order_number');
        $changed = $skipped = [];

        foreach ($shown as $number => $status) {
            $order = $orders->get($number);
            $next = $order ? OrderWorkflow::next($order->order_status, $order->order_fulfilment) : null;
            $reason = match (true) {
                $order === null => 'not found',
                $order->order_status !== $status => 'the status was already changed by someone else',
                $next === null => 'no next status',
                $next === OrderStatus::Completed => 'check the 21+ ID on the order page to complete',
                default => null,
            };

            if ($reason === null) {
                try {
                    $changed[] = $this->workflow->advance($order, $next, $staff);
                } catch (OrderWorkflowException) {
                    $reason = 'the status was already changed by someone else'; // between reading and locking the order
                }
            }
            if ($reason !== null) {
                $skipped[$reason][] = $number;
            }
        }

        return ['changed' => $changed, 'skipped' => $skipped];
    }

    /**
     * Email the customers once every change is saved. After two failures in a row the mail server is taken to be down, so
     * staff don't wait for each remaining order to time out.
     *
     * @param  list<OrderStatusChange>  $changes
     * @return int emails sent
     */
    public function email(array $changes): int
    {
        $sent = $failures = 0;
        foreach ($changes as $change) {
            if ($this->notifier->send($change)) {
                $sent++;
                $failures = 0;
            } elseif (++$failures === 2) {
                break;
            }
        }

        return $sent;
    }
}
