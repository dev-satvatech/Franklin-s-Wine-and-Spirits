<?php

namespace App\Notifications;

use App\Enums\BookingNotificationType;
use App\Events\EventBookingActivity;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** An event booking on the Admin Panel's Notifications page. The words are saved, so they stay as they were at that moment. */
class BookingActivityNotification extends Notification
{
    public function __construct(
        private readonly BookingNotificationType $type,
        private readonly int $eventId,
        private readonly string $title,
        private readonly string $body,
    ) {}

    public static function from(EventBookingActivity $activity): self
    {
        $booking = $activity->booking;
        $event = $booking->event;
        $guests = $booking->store_event_rsvp_guests.' '.Str::plural('guest', $booking->store_event_rsvp_guests);

        $title = match ($activity->type) {
            BookingNotificationType::Created => 'New booking: ',
            BookingNotificationType::Updated => 'Booking changed: ',
            BookingNotificationType::Cancelled => 'Booking cancelled: ',
        }.$event->store_event_title;

        $body = implode(' · ', [
            $booking->store_event_rsvp_name,
            $guests.($activity->guestsBefore === null ? '' : " (was {$activity->guestsBefore})"),
            $event->dateLabel().', '.$event->timeLabel(),
        ]).($activity->staff ? '. By '.$activity->staff->fullName().'.' : '');

        return new self($activity->type, $event->getKey(), $title, $body);
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** What the notifications table's type column says, instead of this class's name. */
    public function databaseType(object $notifiable): string
    {
        return $this->type->value;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['store_event_id' => $this->eventId, 'title' => $this->title, 'body' => $this->body];
    }
}
