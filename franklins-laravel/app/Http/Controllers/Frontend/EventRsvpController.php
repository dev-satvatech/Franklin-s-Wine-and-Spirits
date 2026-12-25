<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\EventRsvpRequest;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Services\Events\EventRsvps;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** RSVP to an event, without an account, and cancelling it with the signed link from the email. */
class EventRsvpController extends Controller
{
    public function __construct(private readonly EventRsvps $rsvps) {}

    /** Spam gets the same answer but nothing is saved or sent. */
    public function store(EventRsvpRequest $request, StoreEvent $event): RedirectResponse
    {
        $page = route('events.show', $event->store_event_slug).'#rsvp';
        abort_unless($event->isPublished(), 404);
        if ($request->isSpam()) {
            return redirect()->to($page)->with('rsvp_sent', ['name' => 'there', 'guests' => 1, 'emailed' => true]);
        }

        try {
            $rsvp = $this->rsvps->reserve($event, $request->rsvpData(), $request->user());
        } catch (ValidationException $e) {
            throw $e->redirectTo($page);
        }

        return redirect()->to($page)->with('rsvp_sent', [
            'name' => $rsvp->store_event_rsvp_name, 'guests' => $rsvp->store_event_rsvp_guests, 'emailed' => $rsvp->store_event_rsvp_emailed_at !== null,
        ]);
    }

    /** Only shows the button: mail scanners open links, and that must not cancel anything. */
    public function confirmCancel(Request $request, StoreEventRsvp $rsvp): View
    {
        return view('frontend.events.cancel', ['rsvp' => $rsvp, 'event' => $rsvp->event, 'action' => $request->fullUrl()]);
    }

    public function cancel(Request $request, StoreEventRsvp $rsvp): RedirectResponse
    {
        if (! $rsvp->event->hasStarted()) {
            $this->rsvps->cancel($rsvp);
        }

        return redirect()->to($request->fullUrl());
    }
}
