<?php

namespace App\Services\Events;

use App\Enums\PartyInquiryNotificationType;
use App\Mail\EventEnquiryReceived;
use App\Models\EventEnquiry;
use App\Notifications\PartyInquiryReceived;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSender;
use App\Services\Notifications\NotificationTypes;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Saves an event enquiry and emails it to the store. The staff chosen on the Notification types page are told in the Admin Panel. */
class EventEnquiryService
{
    public function __construct(private readonly StoreSettings $settings, private readonly NotificationTypes $types, private readonly EmailSender $emails) {}

    /** @param  array<string, mixed>  $data  EventEnquiryRequest::enquiryData() */
    public function submit(array $data): EventEnquiry
    {
        $enquiry = EventEnquiry::create($data);
        $this->notifyStore($enquiry);
        $this->notifyStaff($enquiry);

        return $enquiry;
    }

    /** The enquiry is already saved, so a failed email is logged and never shown to the customer as an error. */
    private function notifyStore(EventEnquiry $enquiry): void
    {
        $recipient = $this->settings->eventsEmail();
        if ($recipient === null) {
            Log::warning('Event enquiry saved but not emailed: no store email is set', ['enquiry' => $enquiry->getKey()]);

            return;
        }

        if ($this->emails->send($recipient, new EventEnquiryReceived($enquiry), ['enquiry' => $enquiry->getKey()]) === EmailResult::Sent) {
            $enquiry->update(['event_enquiry_notified_at' => now()]);
        }
    }

    /** Like the email: a failure is only logged. */
    private function notifyStaff(EventEnquiry $enquiry): void
    {
        try {
            Notification::send($this->types->recipients(PartyInquiryNotificationType::Received), new PartyInquiryReceived($enquiry));
        } catch (Throwable $e) {
            Log::error('Staff notification failed', ['enquiry' => $enquiry->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
