<?php

namespace App\Notifications;

use App\Enums\InquiryNotificationType;
use App\Models\DeliveryClaim;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** A colleague asks an admin to act on a delivery claim. Shows on the admin's Notifications page. */
class ClaimActionRequested extends Notification
{
    public function __construct(
        private readonly DeliveryClaim $claim,
        private readonly User $from,
        private readonly ?string $message,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** What the notifications table's type column says, instead of this class's name. */
    public function databaseType(object $notifiable): string
    {
        return InquiryNotificationType::ClaimAction->value;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'delivery_claim_id' => $this->claim->getKey(),
            'title' => $this->claim->title().' needs your action',
            'body' => $this->from->fullName().' asked you to look at the claim of '.$this->claim->customerName()
                .', order '.$this->claim->delivery_claim_order_number.'.'.($this->message ? ' "'.$this->message.'"' : ''),
        ];
    }
}
