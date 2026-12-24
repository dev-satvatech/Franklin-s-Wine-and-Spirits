<?php

namespace App\Mail;

use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\InquiryNote;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A note on an event enquiry or a delivery claim, with its status and details, sent to the customer. Without a note it says that
 * a claim was resolved or rejected, and holds all customer notes. Never holds an admin note of a claim, and never names the staff member.
 */
class InquiryNoteMail extends Mailable
{
    public function __construct(public Inquiry $inquiry, public ?InquiryNote $note, private readonly ?string $storeEmail) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->storeEmail ? [new Address($this->storeEmail, config('store.name'))] : [],
            subject: $this->heading().($this->note ? '' : ' is '.mb_strtolower($this->inquiry->status()->customerLabel())),
        );
    }

    public function content(): Content
    {
        $claim = $this->inquiry instanceof DeliveryClaim ? $this->inquiry : null;
        [$messageLabel, $message] = $this->inquiry->message();

        return new Content(view: 'emails.inquiries.note', with: [
            'heading' => $this->heading(),
            'status' => $this->inquiry->status(),
            'notes' => $this->note || ! $claim ? [] : $claim->customerNotes()->orderBy('inquiry_note_id')->get(),
            'outcome' => $claim?->delivery_claim_outcome,
            'rows' => $this->inquiry->details(),
            'messageLabel' => $messageLabel,
            'customerMessage' => $message,
            // Only a claim that is in an account can be opened there.
            'url' => $claim?->user_id ? route('account.claims.show', $claim) : null,
        ]);
    }

    private function heading(): string
    {
        return $this->inquiry instanceof DeliveryClaim
            ? 'Your '.strtolower($this->inquiry->delivery_claim_method).' claim #'.$this->inquiry->getKey()
            : 'Your event inquiry #'.$this->inquiry->getKey();
    }
}
