<?php

namespace App\Services\Inquiries;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryNoteAuthor;
use App\Mail\InquiryNoteMail;
use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\InquiryNote;
use App\Models\User;
use App\Services\Orders\DeliveryClaimService;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Notes on event enquiries and delivery claims, and the emails that send them to the customer. */
class InquiryNotes
{
    public function __construct(
        private readonly StoreSettings $settings,
        private readonly DeliveryClaimService $claims,
    ) {}

    public function addFromStaff(Inquiry $inquiry, User $staff, string $body): InquiryNote
    {
        return $this->add($inquiry, $staff, InquiryNoteAuthor::forStaff($staff), $body);
    }

    public function addFromCustomer(DeliveryClaim $claim, User $customer, string $body): InquiryNote
    {
        return $this->add($claim, $customer, InquiryNoteAuthor::Customer, $body);
    }

    /** Emails a note with the inquiry's details to the address on the inquiry. */
    public function emailCustomer(InquiryNote $note, User $staff): bool
    {
        return $this->email($note, $staff, $note->inquiry()->customerEmail());
    }

    /**
     * Emails customers a copy of their own note. Always to their account's confirmed address: the one on the claim is
     * whatever was typed there, so it could be used to send emails to strangers.
     */
    public function emailCopy(InquiryNote $note, User $customer): bool
    {
        return $this->email($note, $customer, $customer->email);
    }

    /** The note is already saved, so a failed email is logged and shown in the history, and never an error page. */
    private function email(InquiryNote $note, User $by, string $to): bool
    {
        $inquiry = $note->inquiry();

        try {
            Mail::to($to)->send(new InquiryNoteMail($inquiry, $note, $this->storeEmail($inquiry)));
            $sent = true;
        } catch (Throwable $e) {
            Log::error('Inquiry note email failed', ['inquiry' => $inquiry->title(), 'note' => $note->getKey(), 'error' => $e->getMessage()]);
            $sent = false;
        }

        $inquiry->activities()->create([
            'user_id' => $by->getKey(),
            'inquiry_note_id' => $note->getKey(),
            'inquiry_activity_actor_name' => $by->fullName(),
            'inquiry_activity_type' => $sent ? InquiryActivityType::Emailed : InquiryActivityType::EmailFailed,
            'inquiry_activity_recipient' => $to,
        ]);

        return $sent;
    }

    private function add(Inquiry $inquiry, User $author, InquiryNoteAuthor $as, string $body): InquiryNote
    {
        return $inquiry->notes()->create([
            'user_id' => $author->getKey(),
            'inquiry_note_author' => $as,
            'inquiry_note_author_name' => $author->fullName(),
            'inquiry_note_author_email' => $author->email,
            'inquiry_note_body' => $body,
        ]);
    }

    /** Where the customer's reply to the email goes: the inbox that gets these inquiries. */
    private function storeEmail(Inquiry $inquiry): ?string
    {
        return $inquiry instanceof DeliveryClaim ? $this->claims->storeEmail() : $this->settings->eventsEmail();
    }
}
