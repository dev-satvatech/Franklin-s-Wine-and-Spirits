<?php

namespace App\Services\Inquiries;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryNoteAuthor;
use App\Enums\InquiryNoteType;
use App\Mail\InquiryNoteMail;
use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\InquiryNote;
use App\Models\User;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSender;
use App\Services\Orders\DeliveryClaimService;
use App\Services\Settings\StoreSettings;
use LogicException;

/** Notes on event enquiries and delivery claims, and the emails to the customer: a note, or that a claim was resolved or rejected. */
class InquiryNotes
{
    public function __construct(
        private readonly StoreSettings $settings,
        private readonly DeliveryClaimService $claims,
        private readonly EmailSender $emails,
    ) {}

    public function addFromStaff(Inquiry $inquiry, User $staff, string $body, InquiryNoteType $type = InquiryNoteType::Admin): InquiryNote
    {
        return $inquiry->notes()->create([
            'user_id' => $staff->getKey(),
            'inquiry_note_type' => $type,
            'inquiry_note_author' => InquiryNoteAuthor::forStaff($staff),
            'inquiry_note_author_name' => $staff->fullName(),
            'inquiry_note_author_email' => $staff->email,
            'inquiry_note_body' => $body,
        ]);
    }

    /** Emails a note with the inquiry's details to the address on the inquiry. */
    public function emailCustomer(InquiryNote $note, User $staff): EmailResult
    {
        if ($note->delivery_claim_id !== null && $note->inquiry_note_type !== InquiryNoteType::Customer) {
            throw new LogicException('An admin note of a claim is never emailed to the customer.');
        }

        return $this->email($note->inquiry(), $note, $staff);
    }

    /**
     * Tells customers that their claims were resolved or rejected, with the reason, the details and the customer notes. After two
     * failures in a row the mail server is taken to be down, so staff don't wait for each remaining claim to time out.
     *
     * @param  iterable<DeliveryClaim>  $claims
     * @return int emails sent
     */
    public function emailDecisions(iterable $claims, User $staff): int
    {
        $sent = $failures = 0;
        foreach ($claims as $claim) {
            if ($failures >= 2) {
                $this->record($claim, null, $staff, false);
            } else {
                $result = $this->email($claim, null, $staff);
                $sent += $result === EmailResult::Sent ? 1 : 0;
                $failures = $result === EmailResult::Failed ? $failures + 1 : 0;
            }
        }

        return $sent;
    }

    /** What it is about is already saved, so a failed email is logged and shown in the history, and never an error page. */
    private function email(Inquiry $inquiry, ?InquiryNote $note, User $staff): EmailResult
    {
        $result = $this->emails->send(
            $inquiry->customerEmail(),
            new InquiryNoteMail($inquiry, $note, $this->storeEmail($inquiry)),
            ['inquiry' => $inquiry->title(), 'note' => $note?->getKey()],
        );
        if ($result !== EmailResult::Off) {
            $this->record($inquiry, $note, $staff, $result === EmailResult::Sent);
        }

        return $result;
    }

    private function record(Inquiry $inquiry, ?InquiryNote $note, User $staff, bool $sent): void
    {
        $inquiry->activities()->create([
            'user_id' => $staff->getKey(),
            'inquiry_note_id' => $note?->getKey(),
            'inquiry_activity_actor_name' => $staff->fullName(),
            'inquiry_activity_type' => $sent ? InquiryActivityType::Emailed : InquiryActivityType::EmailFailed,
            'inquiry_activity_to' => $note ? null : $inquiry->status(),
            'inquiry_activity_recipient' => $inquiry->customerEmail(),
        ]);
    }

    /** Where the customer's reply to the email goes: the inbox that gets these inquiries. */
    private function storeEmail(Inquiry $inquiry): ?string
    {
        return $inquiry instanceof DeliveryClaim ? $this->claims->storeEmail() : $this->settings->eventsEmail();
    }
}
