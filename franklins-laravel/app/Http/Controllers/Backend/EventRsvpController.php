<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Events\AddRsvpRequest;
use App\Http\Requests\Backend\Events\ChangeGuestsRequest;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Services\Events\EventRsvps;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The guest list on an event's page. Normal forms; only the emails about a change are sent by admin-events.js, a few at a time. */
class EventRsvpController extends Controller
{
    public function __construct(private readonly EventRsvps $rsvps) {}

    public function store(AddRsvpRequest $request, StoreEvent $event): RedirectResponse
    {
        try {
            $rsvp = $this->rsvps->add($event, $request->rsvpData(), $request->user());
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('admin.events.show', $event).'#guests');
        }

        return $this->back($event, $rsvp->store_event_rsvp_emailed_at !== null ? 'Booking added. The guest was emailed.' : 'Booking added. No email was sent.');
    }

    public function update(ChangeGuestsRequest $request, StoreEvent $event, StoreEventRsvp $rsvp): RedirectResponse
    {
        try {
            $this->rsvps->changeGuests($rsvp, $request->integer('guest_count'), $request->user());
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('admin.events.show', $event).'#guests');
        }

        return $this->back($event, 'Guest count saved. The guest was not emailed.');
    }

    public function cancel(Request $request, StoreEvent $event, StoreEventRsvp $rsvp): RedirectResponse
    {
        $this->rsvps->cancel($rsvp, $request->user());

        return $this->back($event, 'Booking cancelled. The guest was not emailed.');
    }

    /** Without JavaScript one press emails the next few guests. */
    public function tell(Request $request, StoreEvent $event): JsonResponse|RedirectResponse
    {
        $result = $this->rsvps->tellNext($event);
        $message = $result['sent'].' '.Str::plural('guest', $result['sent']).' emailed.'
            .($result['failed'] ? ' Then an email could not be sent. Try again later.' : ($result['left'] > 0 ? " {$result['left']} left." : ''));

        return $request->expectsJson() ? response()->json($result + ['message' => $message]) : $this->back($event, $message);
    }

    public function dontTell(StoreEvent $event): RedirectResponse
    {
        $this->rsvps->dontTell($event);

        return $this->back($event, 'The guests were not emailed about the change.');
    }

    private function back(StoreEvent $event, string $message): RedirectResponse
    {
        return redirect()->to(route('admin.events.show', $event).'#guests')->with('status', $message);
    }
}
