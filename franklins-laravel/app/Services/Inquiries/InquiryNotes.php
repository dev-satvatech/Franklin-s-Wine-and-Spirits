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
        return $inquiry->notes()->create([
            'user_id' => $staff->getKey(),
            'inquiry_note_author' => InquiryNoteAuthor::forStaff($staff),
            'inquiry_note_author_name' => $staff->fullName(),
            'inquiry_note_author_email' => $staff->email,
            'inquiry_note_body' => $body,
        ]);
    }

    /**
     * Emails a note with the inquiry's details to the address on the inquiry. The note is already saved, so a failed email
     * is logged and shown in the history, and never an error page.
     */
    public function emailCustomer(InquiryNote $note, User $staff): bool
    {
        $inquiry = $note->inquiry();
        $to = $inquiry->customerEmail();

        try {
            Mail::to($to)->send(new InquiryNoteMail($inquiry, $note, $this->storeEmail($inquiry)));
            $sent = true;
        } catch (Throwable $e) {
            Log::error('Inquiry note email failed', ['inquiry' => $inquiry->title(), 'note' => $note->getKey(), 'error' => $e->getMessage()]);
            $sent = false;
        }

        $inquiry->activities()->create([
            'user_id' => $staff->getKey(),
            'inquiry_note_id' => $note->getKey(),
            'inquiry_activity_actor_name' => $staff->fullName(),
            'inquiry_activity_type' => $sent ? InquiryActivityType::Emailed : InquiryActivityType::EmailFailed,
            'inquiry_activity_recipient' => $to,
        ]);

        return $sent;
    }

    /** Where the customer's reply to the email goes: the inbox that gets these inquiries. */
    private function storeEmail(Inquiry $inquiry): ?string
    {
        return $inquiry instanceof DeliveryClaim ? $this->claims->storeEmail() : $this->settings->eventsEmail();
    }
}
