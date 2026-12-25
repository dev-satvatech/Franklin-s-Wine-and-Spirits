<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Models\EventEnquiry;
use App\Services\Emails\EmailContent;
use App\Services\Emails\EmailValues;
use Illuminate\Mail\Mailables\Address;

/** New event enquiry, sent to the store. Replying to it writes to the customer. */
class EventEnquiryReceived extends TemplateMail
{
    public function __construct(public EventEnquiry $enquiry) {}

    public function template(): EmailTemplate
    {
        return EmailTemplate::StoreNewInquiry;
    }

    protected function answerTo(): Address
    {
        return new Address($this->enquiry->event_enquiry_email, $this->enquiry->customerName());
    }

    protected function values(): EmailValues
    {
        $e = $this->enquiry;

        return EmailContent::inquiry([
            'first_name' => $e->event_enquiry_first_name,
            'customer_name' => $e->customerName(),
            'customer_email' => $e->event_enquiry_email,
            'customer_phone' => $e->event_enquiry_phone,
            'event_type' => $e->event_enquiry_type,
            'event_date' => $e->event_enquiry_date->format('M j, Y'),
        ], $e->details(), $e->message());
    }
}
