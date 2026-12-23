<?php

namespace App\Services\Orders;

use App\Mail\DeliveryClaimReceived;
use App\Models\DeliveryClaim;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Saves a delivery or shipping claim and emails it to the store. It changes no order and refunds nothing. */
class DeliveryClaimService
{
    public function __construct(private readonly StoreDetails $store, private readonly StoreSettings $settings) {}

    /** @param  array<string, mixed>  $data  DeliveryClaimRequest::claimData() */
    public function submit(array $data): DeliveryClaim
    {
        $claim = DeliveryClaim::create($data);
        $this->notifyStore($claim);

        return $claim;
    }

    /** The claim is already saved, so a failed email is logged and never shown to the customer as an error. */
    private function notifyStore(DeliveryClaim $claim): void
    {
        // The new-order address when set, otherwise the store's own email (options: store_email).
        $recipient = $this->settings->orderEmail() ?: $this->store->all()['email'];
        if (! $recipient) {
            Log::warning('Delivery claim saved but not emailed: no store email is set', ['claim' => $claim->getKey()]);

            return;
        }

        try {
            Mail::to($recipient)->send(new DeliveryClaimReceived($claim));
            $claim->update(['delivery_claim_notified_at' => now()]);
        } catch (Throwable $e) {
            Log::error('Delivery claim email failed', ['claim' => $claim->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
