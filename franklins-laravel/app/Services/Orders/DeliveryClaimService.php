<?php

namespace App\Services\Orders;

use App\Mail\DeliveryClaimReceived;
use App\Models\DeliveryClaim;
use App\Models\User;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSender;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Facades\Log;

/**
 * Saves a delivery or shipping claim and emails it to the store. It changes no order and refunds nothing.
 *
 * Whose claim it is follows the rule of guest orders (GuestAccounts): the signed-in customer's; else the account's whose
 * confirmed email is on the claim; else nobody's, until an account confirms that email (join()).
 */
class DeliveryClaimService
{
    public function __construct(private readonly StoreDetails $store, private readonly StoreSettings $settings, private readonly EmailSender $emails) {}

    /** @param  array<string, mixed>  $data  DeliveryClaimRequest::claimData() */
    public function submit(array $data, ?User $customer = null): DeliveryClaim
    {
        $customer ??= User::where('email', $data['delivery_claim_email'])->whereNotNull('email_verified_at')->first();
        $claim = DeliveryClaim::create($data + ['user_id' => $customer?->getKey()]);
        $this->notifyStore($claim);

        return $claim;
    }

    /** Once an email is confirmed, claims sent with it by a guest join the account. */
    public function join(User $user): void
    {
        DeliveryClaim::whereNull('user_id')
            ->whereRaw('LOWER(delivery_claim_email) = ?', [mb_strtolower($user->email)])
            ->update(['user_id' => $user->getKey()]);
    }

    /** The new-order address when set, otherwise the store's own email (options: store_email). */
    public function storeEmail(): ?string
    {
        return ($this->settings->orderEmail() ?: $this->store->all()['email']) ?: null;
    }

    /** The claim is already saved, so a failed email is logged and never shown to the customer as an error. */
    private function notifyStore(DeliveryClaim $claim): void
    {
        $recipient = $this->storeEmail();
        if ($recipient === null) {
            Log::warning('Delivery claim saved but not emailed: no store email is set', ['claim' => $claim->getKey()]);

            return;
        }

        if ($this->emails->send($recipient, new DeliveryClaimReceived($claim), ['claim' => $claim->getKey()]) === EmailResult::Sent) {
            $claim->update(['delivery_claim_notified_at' => now()]);
        }
    }
}
