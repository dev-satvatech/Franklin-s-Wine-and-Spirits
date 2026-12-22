<?php

namespace App\Services\Admin;

use App\Models\Order;

/** How many orders are in each status. */
class OrderQueue
{
    /** @var array<string, int>|null */
    private ?array $counts = null;

    /** @param  string  $tab  a key of OrderStatusView::TABS */
    public function count(string $tab): int
    {
        $this->counts ??= Order::query()->toBase()
            ->groupBy('order_status')
            ->selectRaw('order_status, COUNT(*) AS orders')
            ->pluck('orders', 'order_status')
            ->map(fn ($n) => (int) $n)->all();

        return $this->counts[OrderStatusView::TABS[$tab]->value] ?? 0;
    }

    /** Orders that still need work. */
    public function open(): int
    {
        return array_sum(array_map($this->count(...), OrderStatusView::OPEN));
    }
}
