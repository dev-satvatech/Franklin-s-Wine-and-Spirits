<?php

namespace App\Notifications;

use App\Enums\PartyInquiryNotificationType;
use App\Models\EventEnquiry;
use Illuminate\Notifications\Notification;

/** A new Weddings & Parties inquiry on the Admin Panel's Notifications page. */
class PartyInquiryReceived extends Notification
{
    public function __construct(private readonly EventEnquiry $enquiry) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** What the notifications table's type column says, instead of this class's name. */
    public function databaseType(object $notifiable): string
    {
        return PartyInquiryNotificationType::Received->value;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $guests = $this->enquiry->event_enquiry_guests;

        return [
            'event_enquiry_id' => $this->enquiry->getKey(),
            'title' => 'New inquiry: '.$this->enquiry->event_enquiry_type,
            'body' => implode(' · ', [
                $this->enquiry->customerName(),
                number_format($guests).($guests === 1 ? ' guest' : ' guests'),
                $this->enquiry->event_enquiry_date->format('D, M j, Y'),
            ]),
        ];
    }
}
