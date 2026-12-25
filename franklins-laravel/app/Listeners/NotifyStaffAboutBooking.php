<?php

namespace App\Listeners;

use App\Events\EventBookingActivity;
use App\Notifications\BookingActivityNotification;
use App\Services\Notifications\NotificationTypes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Tells the staff chosen for this kind of event. Laravel finds this class by itself. A failure never undoes or stops the booking. */
class NotifyStaffAboutBooking
{
    public function __construct(private readonly NotificationTypes $types) {}

    public function handle(EventBookingActivity $event): void
    {
        try {
            Notification::send($this->types->recipients($event->type), BookingActivityNotification::from($event));
        } catch (Throwable $e) {
            Log::error('Staff notification failed', ['rsvp' => $event->booking->getKey(), 'type' => $event->type->value, 'error' => $e->getMessage()]);
        }
    }
}
