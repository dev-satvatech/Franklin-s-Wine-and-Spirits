<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Enums\InquiryStatus;
use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\InquiryNote;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Illuminate\Mail\Mailables\Address;
use InvalidArgumentException;

/**
 * A note on an event enquiry or a delivery claim, with its status and details, sent to the customer. Without a note it says that
 * a claim was resolved or rejected, and holds all customer notes. Never holds an admin note of a claim, and never names the staff member.
 */
class InquiryNoteMail extends TemplateMail
{
    public function __construct(public Inquiry $inquiry, public ?InquiryNote $note, private readonly ?string $storeEmail) {}

    public function template(): EmailTemplate
    {
        return match (true) {
            $this->note !== null => $this->inquiry instanceof DeliveryClaim ? EmailTemplate::ClaimNote : EmailTemplate::InquiryNote,
            default => EmailTemplate::forClaimStatus($this->inquiry->status())
                ?? throw new InvalidArgumentException('There is no email about the status '.$this->inquiry->status()->value),
        };
    }

    protected function answerTo(): ?Address
    {
        return $this->storeEmail ? new Address($this->storeEmail, $this->storeName()) : null;
    }

    protected function values(): EmailValues
    {
        $claim = $this->inquiry instanceof DeliveryClaim ? $this->inquiry : null;
        $status = $this->inquiry->status();
        $store = $this->storeName();

        return EmailContent::inquiry(
            [
                'customer_name' => $this->inquiry->customerName(),
                'inquiry_title' => ($claim ? strtolower($claim->delivery_claim_method).' claim #' : 'event inquiry #').$this->inquiry->getKey(),
                'status' => $status->customerLabel(),
            ],
            $this->inquiry->details(),
            $this->inquiry->message(),
            note: $this->note ? ['title' => $this->note->isFromCustomer() ? 'Your note' : 'Note from '.$store, 'body' => $this->note->inquiry_note_body] : null,
            outcome: $claim?->delivery_claim_outcome
                ? ['title' => $status === InquiryStatus::Rejected ? 'Why we rejected it' : 'How we resolved it', 'body' => $claim->delivery_claim_outcome] : null,
            notes: $this->note || ! $claim ? [] : $claim->customerNotes()->orderBy('inquiry_note_id')->get()->map(fn (InquiryNote $note) => [
                'body' => $note->inquiry_note_body,
                'by' => ($note->isFromCustomer() ? 'You' : $store).', '.$note->inquiry_note_created_at->toImmutable()->setTimezone(StoreSettings::timezone())->format('M j, Y g:i A'),
            ])->all(),
            // Only a claim that is in an account can be opened there.
            claimUrl: $claim?->user_id ? route('account.claims.show', $claim) : null,
        );
    }

    private function storeName(): string
    {
        return app(StoreDetails::class)->all()['name'];
    }
}
