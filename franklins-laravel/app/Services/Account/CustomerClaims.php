<?php

namespace App\Services\Account;

use App\Enums\InquiryStatus;
use App\Models\DeliveryClaim;
use App\Models\InquiryNote;
use App\Models\User;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonInterface;

/** A customer's own delivery and shipping claims in My Account. Always through the customer, so nobody sees someone else's. */
class CustomerClaims
{
    /** More than anyone sends; anybody can put any email on a claim, so the page needs a limit. */
    public const LIMIT = 50;

    /** @return list<array<string, string>> newest first */
    public function rows(User $user): array
    {
        return $user->deliveryClaims()->orderByDesc('delivery_claim_id')->limit(self::LIMIT)->get()->map(fn (DeliveryClaim $claim) => [
            'title' => $claim->title(),
            'url' => route('account.claims.show', $claim),
            'date' => $this->time($claim->delivery_claim_created_at, 'M j, Y'),
            'order' => $claim->delivery_claim_order_number,
            'type' => $claim->delivery_claim_method.' · '.$claim->delivery_claim_type,
            'status' => $claim->status()->customerLabel(),
            'statusKey' => $claim->status()->value,
        ])->all();
    }

    public function find(User $user, int $id): DeliveryClaim
    {
        return $user->deliveryClaims()->findOrFail($id);
    }

    /** @return array<string, mixed> */
    public function details(DeliveryClaim $claim): array
    {
        [$messageLabel, $message] = $claim->message();

        return [
            'title' => $claim->title(),
            'sentAt' => $this->time($claim->delivery_claim_created_at),
            'status' => $claim->status()->customerLabel(),
            'statusKey' => $claim->status()->value,
            'outcomeTitle' => $claim->status() === InquiryStatus::Rejected ? 'Why we rejected your claim' : 'How we resolved your claim',
            'outcome' => $claim->delivery_claim_outcome,
            'details' => $claim->details(),
            'messageLabel' => $messageLabel,
            'message' => $message,
            'notes' => $this->notes($claim),
            'canWrite' => $this->canWrite($claim),
            'notesUrl' => route('account.claims.notes.store', $claim),
        ];
    }

    public function canWrite(DeliveryClaim $claim): bool
    {
        return $claim->status() !== InquiryStatus::Spam;
    }

    /** Oldest first, like a conversation. Staff write as the store: their names and emails stay in the Admin Panel. */
    public function notes(DeliveryClaim $claim): array
    {
        return $claim->notes()->orderBy('inquiry_note_id')->get()->map(fn (InquiryNote $note) => [
            'mine' => $note->isFromCustomer(),
            'author' => $note->isFromCustomer() ? 'You' : config('store.name'),
            'text' => $note->inquiry_note_body,
            'time' => $this->time($note->inquiry_note_created_at),
        ])->all();
    }

    private function time(CarbonInterface $time, string $format = 'M j, Y g:i A'): string
    {
        return $time->toImmutable()->setTimezone(StoreSettings::timezone())->format($format);
    }
}
