<?php

namespace App\Services\Admin;

use App\Support\Money;

/** The orders list as rows of a CSV file: the same tab, search, filters and order, without pages. */
class OrderExport
{
    public const HEADINGS = ['Order', 'Placed', 'Status', 'Type', 'Town', 'Customer', 'Email', 'Phone', 'Payment', 'Units', 'Subtotal', 'Discount', 'Delivery fee', 'Tax', 'Tip', 'Total'];

    public function __construct(
        private readonly OrderListing $listing,
        private readonly OrderText $text,
    ) {}

    /** @return \Generator<int, list<string|int>> */
    public function rows(OrderFilters $filters): \Generator
    {
        foreach ($this->listing->all($filters) as $order) {
            $row = $this->text->row($order);
            yield [
                $row['number'],
                $this->text->local($order->order_placed_at)->format('Y-m-d H:i'),
                OrderStatusView::label($order->order_status),
                $row['delivery'] ? 'Delivery' : 'Pickup',
                $row['delivery'] ? (string) $row['town'] : '',
                $row['customer'],
                $row['email'],
                $row['phone'],
                $row['payment']['label'],
                (int) $order->units,
                ...array_map(fn ($amount) => Money::toDecimal(Money::toCents($amount)), [$order->order_subtotal, $order->order_discount_total, $order->order_delivery_fee, $order->order_tax_total, $order->order_tip_amount, $order->order_total]),
            ];
        }
    }
}
