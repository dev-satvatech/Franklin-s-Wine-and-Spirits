<?php

namespace App\Services\Events;

use App\Enums\BookingNotificationType;
use App\Enums\EventRsvpStatus;
use App\Events\EventBookingActivity;
use App\Mail\EventRsvpConfirmed;
use App\Mail\EventRsvpReceived;
use App\Mail\EventRsvpUpdated;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Models\User;
use App\Services\Settings\StoreSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Who is coming to an event. An RSVP reserves places and nothing else: there is no payment and no order.
 * Places are counted while the event's row is locked, so the last one can't be given away twice.
 */
class EventRsvps
{
    /** Guests emailed in one request. Emails are sent while the page waits, so the page's script asks again for the rest. */
    public const BATCH = 10;

    public function __construct(private readonly EventSettings $settings, private readonly StoreSettings $store) {}

    /** Whether the event takes RSVPs on the website: the switch for all events, its own switch, and it is still to come. */
    public function takes(StoreEvent $event): bool
    {
        return $this->settings->rsvpEnabled() && $event->store_event_rsvp_enabled && $event->isPublished() && ! $event->hasStarted();
    }

    /** Whether a guest may still cancel on the website. Staff can always cancel. */
    public function guestCanCancel(StoreEvent $event): bool
    {
        return ! $event->hasStarted() && $this->settings->cancelUntil($event)?->isFuture() === true;
    }

    /**
     * A customer's RSVP. Both emails go out after it is saved; one that fails is logged and never undoes the RSVP.
     *
     * @param  array{name: string, email: string, phone: string, guests: int}  $data
     *
     * @throws ValidationException
     */
    public function reserve(StoreEvent $event, array $data, ?User $customer = null): StoreEventRsvp
    {
        $rsvp = DB::transaction(function () use ($event, $data, $customer) {
            $event = $this->locked($event);
            if (! $this->takes($event)) {
                throw ValidationException::withMessages(['event' => 'This event doesn’t take bookings any more.']);
            }

            return $this->put($event, $data, ['user_id' => $customer?->getKey(), 'store_event_rsvp_age_confirmed_at' => now()]);
        });

        $this->confirm($rsvp);
        $this->tellStore($rsvp);
        event(new EventBookingActivity(BookingNotificationType::Created, $rsvp));

        return $rsvp;
    }

    /**
     * One that staff write down, for example from a phone call. It doesn't need the switches, only an event that is not over.
     *
     * @param  array{name: string, email: string|null, phone: string, guests: int}  $data
     *
     * @throws ValidationException
     */
    public function add(StoreEvent $event, array $data, User $staff): StoreEventRsvp
    {
        $rsvp = DB::transaction(function () use ($event, $data) {
            $event = $this->locked($event);
            if (! $event->isPublished() || $event->isOver()) {
                throw ValidationException::withMessages(['event' => 'Bookings can only be added to a published event that is not over.']);
            }

            return $this->put($event, $data);
        });
        Log::info('Event RSVP added by staff', ['rsvp' => $rsvp->getKey(), 'by_user_id' => $staff->getKey()]);
        $this->confirm($rsvp);
        event(new EventBookingActivity(BookingNotificationType::Created, $rsvp, $staff));

        return $rsvp;
    }

    /**
     * Staff change how many people a guest brings. The guest gets no email.
     *
     * @throws ValidationException
     */
    public function changeGuests(StoreEventRsvp $rsvp, int $guests, User $staff): void
    {
        $before = DB::transaction(function () use ($rsvp, $guests) {
            $event = $this->locked($rsvp->event);
            $rsvp->refresh();
            if (! $rsvp->isConfirmed()) {
                throw ValidationException::withMessages(['guest_count' => 'This booking is cancelled.']);
            }
            $left = $event->placesLeft();
            $most = $left === null ? null : $left + $rsvp->store_event_rsvp_guests;
            // Fewer is always fine, also when the event has more guests than places.
            if ($most !== null && $guests > $most && $guests > $rsvp->store_event_rsvp_guests) {
                throw ValidationException::withMessages(['guest_count' => "There is only room for {$most} here."]);
            }
            $before = $rsvp->store_event_rsvp_guests;
            $rsvp->update(['store_event_rsvp_guests' => $guests]);

            return $before;
        });
        Log::info('Event RSVP guests changed by staff', ['rsvp' => $rsvp->getKey(), 'guests' => $guests, 'by_user_id' => $staff->getKey()]);
        if ($before !== $guests) {
            event(new EventBookingActivity(BookingNotificationType::Updated, $rsvp, $staff, $before));
        }
    }

    /** Gives the places back. Returns false when it was cancelled already. */
    public function cancel(StoreEventRsvp $rsvp, ?User $staff = null): bool
    {
        $cancelled = DB::transaction(function () use ($rsvp) {
            $this->locked($rsvp->event);
            $rsvp->refresh();

            return $rsvp->isConfirmed()
                && $rsvp->update(['store_event_rsvp_status' => EventRsvpStatus::Cancelled, 'store_event_rsvp_cancelled_at' => now()]);
        });
        if ($cancelled && $staff !== null) {
            Log::info('Event RSVP cancelled by staff', ['rsvp' => $rsvp->getKey(), 'by_user_id' => $staff->getKey()]);
        } elseif ($cancelled) {
            $this->tellStore($rsvp);
        }
        if ($cancelled) {
            event(new EventBookingActivity(BookingNotificationType::Cancelled, $rsvp, $staff));
        }

        return $cancelled;
    }

    /** Guests with an email address who have not had an email since the event's last change. */
    public function toTell(StoreEvent $event): int
    {
        return $event->store_event_changed_at === null || $event->isOver() ? 0 : $this->waiting($event)->count();
    }

    /**
     * Emails the change to the next guests who don't know about it.
     *
     * @return array{sent: int, left: int, failed: bool}
     */
    public function tellNext(StoreEvent $event): array
    {
        $sent = 0;
        if ($this->toTell($event) > 0) {
            foreach ($this->waiting($event)->orderBy('store_event_rsvp_id')->limit(self::BATCH)->get() as $rsvp) {
                if (! $this->send($rsvp, new EventRsvpUpdated($rsvp->setRelation('event', $event)))) {
                    return ['sent' => $sent, 'left' => $this->toTell($event), 'failed' => true];
                }
                $sent++;
            }
        }

        return ['sent' => $sent, 'left' => $this->toTell($event), 'failed' => false];
    }

    /** Staff decided that the guests don't need an email about the change. */
    public function dontTell(StoreEvent $event): void
    {
        $event->store_event_changed_at = null;
        $event->save();
    }

    private function locked(StoreEvent $event): StoreEvent
    {
        return StoreEvent::query()->lockForUpdate()->findOrFail($event->getKey());
    }

    /** @return Builder<StoreEventRsvp> */
    private function waiting(StoreEvent $event): Builder
    {
        return StoreEventRsvp::query()->where('store_event_id', $event->getKey())->confirmed()->whereNotNull('store_event_rsvp_email')
            ->where(fn (Builder $q) => $q->whereNull('store_event_rsvp_emailed_at')->orWhere('store_event_rsvp_emailed_at', '<', $event->store_event_changed_at));
    }

    /**
     * Saves it when there is room. One that was cancelled is used again, because an email address is on an event once.
     *
     * @param  array{name: string, email: string|null, phone: string, guests: int}  $data
     * @param  array<string, mixed>  $more
     */
    private function put(StoreEvent $event, array $data, array $more = []): StoreEventRsvp
    {
        $rsvp = $data['email'] === null ? null : $event->rsvps()->where('store_event_rsvp_email', $data['email'])->first();
        if ($rsvp?->isConfirmed()) {
            throw ValidationException::withMessages(['email' => 'There is already a booking with this email address. To change it, '
                .($this->guestCanCancel($event) ? 'cancel it with the link in the confirmation email first, or call the store.' : 'call the store.')]);
        }
        $left = $event->placesLeft();
        if ($left !== null && $data['guests'] > $left) {
            throw ValidationException::withMessages(['guests' => match ($left) {
                0 => 'This event is fully booked.',
                1 => 'Only 1 place is left.',
                default => "Only {$left} places are left.",
            }]);
        }

        $rsvp ??= $event->rsvps()->make();
        $rsvp->fill($more + [
            'user_id' => null,
            'store_event_rsvp_name' => $data['name'],
            'store_event_rsvp_email' => $data['email'],
            'store_event_rsvp_phone' => $data['phone'],
            'store_event_rsvp_guests' => $data['guests'],
            'store_event_rsvp_status' => EventRsvpStatus::Confirmed,
            'store_event_rsvp_age_confirmed_at' => null,
            'store_event_rsvp_cancelled_at' => null,
            'store_event_rsvp_emailed_at' => null,
        ])->save();

        return $rsvp->setRelation('event', $event);
    }

    private function confirm(StoreEventRsvp $rsvp): void
    {
        if ($rsvp->store_event_rsvp_email !== null) {
            $this->send($rsvp, new EventRsvpConfirmed($rsvp));
        }
    }

    private function send(StoreEventRsvp $rsvp, Mailable $mail): bool
    {
        try {
            Mail::to($rsvp->store_event_rsvp_email)->send($mail);
            $rsvp->update(['store_event_rsvp_emailed_at' => now()]);

            return true;
        } catch (Throwable $e) {
            Log::error('Event RSVP email failed', ['rsvp' => $rsvp->getKey(), 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** A new RSVP, or one its guest cancelled. */
    private function tellStore(StoreEventRsvp $rsvp): void
    {
        $recipient = $this->store->eventsEmail();
        if ($recipient === null) {
            Log::warning('Event RSVP saved but not emailed: no store email is set', ['rsvp' => $rsvp->getKey()]);

            return;
        }
        try {
            Mail::to($recipient)->send(new EventRsvpReceived($rsvp));
        } catch (Throwable $e) {
            Log::error('Event RSVP email to the store failed', ['rsvp' => $rsvp->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
