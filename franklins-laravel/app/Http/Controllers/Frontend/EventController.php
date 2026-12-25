<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Events\EventFilters;
use App\Services\Events\EventRsvps;
use App\Services\Events\EventSettings;
use App\Services\Events\PublicEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Tastings & events: the list and calendar at /events, and a page for each event. */
class EventController extends Controller
{
    public function __construct(private readonly PublicEvents $events, private readonly EventSettings $settings) {}

    /** events.js asks for the same page when a filter changes and takes the results out of it. */
    public function index(Request $request): View
    {
        $filters = EventFilters::fromQuery($request->query(), $this->settings->rsvpEnabled());

        return view('frontend.events.index', [
            'filters' => $filters,
            'events' => $filters->calendar ? $this->events->month($filters) : $this->events->upcoming($filters),
            'settings' => $this->settings,
        ]);
    }

    public function show(Request $request, EventRsvps $rsvps, string $slug): View
    {
        $event = $this->events->find($slug);

        return view('frontend.events.show', [
            'event' => $event,
            'takesRsvps' => $rsvps->takes($event),
            'sent' => $request->session()->get('rsvp_sent'),
            'customer' => $request->user(),
        ]);
    }
}
