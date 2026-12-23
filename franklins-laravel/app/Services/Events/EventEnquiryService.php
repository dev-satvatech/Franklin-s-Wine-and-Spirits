<?php

namespace App\Services\Events;

use App\Mail\EventEnquiryReceived;
use App\Models\EventEnquiry;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Saves an event enquiry and emails it to the store. */
class EventEnquiryService
{
    public function __construct(private readonly StoreSettings $settings) {}

    /** @param  array<string, mixed>  $data  EventEnquiryRequest::enquiryData() */
    public function submit(array $data): EventEnquiry
    {
        $enquiry = EventEnquiry::create($data);
        $this->notifyStore($enquiry);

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

        try {
            Mail::to($recipient)->send(new EventEnquiryReceived($enquiry));
            $enquiry->update(['event_enquiry_notified_at' => now()]);
        } catch (Throwable $e) {
            Log::error('Event enquiry email failed', ['enquiry' => $enquiry->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
