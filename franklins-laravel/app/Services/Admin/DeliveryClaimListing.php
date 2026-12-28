<?php

namespace App\Services\Admin;

use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use Illuminate\Database\Eloquent\Builder;

/** Delivery & shipping claims as rows ready to show. */
class DeliveryClaimListing extends InquiryListing
{
    public function statuses(): array
    {
        return DeliveryClaim::STATUSES;
    }

    public function filters(): array
    {
        return [
            'type' => ['label' => 'Claim type', 'all' => 'All claim types', 'column' => 'delivery_claim_type', 'options' => DeliveryClaim::TYPES],
            'method' => ['label' => 'Delivery or shipping', 'all' => 'Delivery and shipping', 'column' => 'delivery_claim_method', 'options' => DeliveryClaim::METHODS],
        ];
    }

    protected function query(): Builder
    {
        return DeliveryClaim::query();
    }

    protected function indexRoute(): string
    {
        return 'admin.delivery-claims.index';
    }

    public function module(): string
    {
        return 'delivery-claims';
    }

    public function noun(): string
    {
        return 'claim';
    }

    protected function prefix(): string
    {
        return 'delivery_claim';
    }

    protected function searchColumns(): array
    {
        return ['delivery_claim_name', 'delivery_claim_email', 'delivery_claim_phone', 'delivery_claim_order_number'];
    }

    protected function numberColumn(): string
    {
        return 'delivery_claim_order_number';
    }

    /** @param  DeliveryClaim  $inquiry */
    protected function row(Inquiry $inquiry): array
    {
        return [
            'url' => route('admin.delivery-claims.show', $inquiry),
            'order' => $inquiry->delivery_claim_order_number,
            'type' => $inquiry->delivery_claim_type,
            'method' => $inquiry->delivery_claim_method,
            'wants' => $inquiry->delivery_claim_wants,
        ];
    }
}
