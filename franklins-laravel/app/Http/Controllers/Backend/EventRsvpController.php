<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Events\AddRsvpRequest;
use App\Http\Requests\Backend\Events\ChangeGuestsRequest;
use App\Mail\EventRsvpUpdated;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Services\Emails\EmailTemplates;
use App\Services\Events\EventRsvps;
use App\Services\Events\EventSettings;
use App\Services\Events\GuestListExport;
use App\Services\Events\GuestSearch;
use App\Services\Events\StoreEvents;
use App\Support\CsvFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The guest list on an event's page. Normal forms; only the emails about a change are sent by admin-events.js, a few at a time. */
class EventRsvpController extends Controller
{
    public function __construct(private readonly EventRsvps $rsvps, private readonly EventSettings $settings) {}

    /** For the search in the Guests card: with ?suggest=1 the suggestions while typing, without it the numbers of everything found. */
    public function search(Request $request, StoreEvent $event, GuestSearch $search): JsonResponse
    {
        $typed = $request->query('q');
        $typed = is_string($typed) ? trim(mb_substr($typed, 0, 100)) : '';
        $found = $search->find($event, $typed);

        return response()->json($request->boolean('suggest')
            ? ['html' => view('backend.events.partials.guest-suggestions', ['rsvps' => $found->take(GuestSearch::SUGGESTIONS), 'event' => $event, 'search' => $typed])->render()]
            : ['ids' => $found->modelKeys()]);
    }

    /** The Guests card as a CSV file. Needs events.export as well (the route's can: check). */
    public function export(Request $request, StoreEvent $event, GuestListExport $export): StreamedResponse
    {
        Log::info('Guest list exported', ['event' => $event->getKey(), 'by_user_id' => $request->user()->getKey()]);

        return CsvFile::download("guests-{$event->store_event_slug}.csv", GuestListExport::HEADINGS, $export->rows($event));
    }

    public function store(AddRsvpRequest $request, StoreEvent $event): JsonResponse|RedirectResponse
    {
        try {
            $rsvp = $this->rsvps->add($event, $request->rsvpData(), $request->user());
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('admin.events.show', $event).'#guests');
        }

        return $this->back($request, $event, $rsvp->store_event_rsvp_emailed_at !== null ? 'Booking added. The guest was emailed.' : 'Booking added. No email was sent.');
    }

    public function update(ChangeGuestsRequest $request, StoreEvent $event, StoreEventRsvp $rsvp): JsonResponse|RedirectResponse
    {
        try {
            $this->rsvps->changeGuests($rsvp, $request->integer('guest_count'), $request->user());
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('admin.events.show', $event).'#guests');
        }

        return $this->back($request, $event, 'Guest count saved. The guest was not emailed.');
    }

    public function cancel(Request $request, StoreEvent $event, StoreEventRsvp $rsvp): JsonResponse|RedirectResponse
    {
        $this->rsvps->cancel($rsvp, $request->user());

        return $this->back($request, $event, 'Booking cancelled. The guest was not emailed.');
    }

    /** Without JavaScript one press emails the next few guests. */
    public function tell(Request $request, StoreEvent $event, EmailTemplates $emails): JsonResponse|RedirectResponse
    {
        $template = EventRsvpUpdated::templateFor($event);
        if (! $emails->enabled($template)) {
            throw ValidationException::withMessages(['tell' => "The email “{$template->label()}” is switched off. An admin can switch it on under Emails."]);
        }
        $result = $this->rsvps->tellNext($event);
        $message = $result['sent'].' '.Str::plural('guest', $result['sent']).' emailed.'
            .($result['failed'] ? ' Then an email could not be sent. Try again later.' : ($result['left'] > 0 ? " {$result['left']} left." : ''));

        return $request->expectsJson() ? response()->json($result + ['message' => $message]) : $this->back($request, $event, $message);
    }

    public function dontTell(Request $request, StoreEvent $event): JsonResponse|RedirectResponse
    {
        $this->rsvps->dontTell($event);

        return $this->back($request, $event, 'The guests were not emailed about the change.');
    }

    /** admin-events.js gets the parts of the page to draw again; without JavaScript the page itself is loaded again. */
    private function back(Request $request, StoreEvent $event, string $message): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->to(route('admin.events.show', $event).'#guests')->with('status', $message);
        }
        $rsvps = $event->guestList();

        return response()->json([
            'message' => rtrim($message, '.'),
            'parts' => [
                'guests' => view('backend.events.partials.guests', ['event' => $event, 'rsvps' => $rsvps, 'rsvpOn' => $this->settings->rsvpEnabled()])->render(),
                'tell' => view('backend.events.partials.tell', ['event' => $event, 'toTell' => $this->rsvps->toTell($event)])->render(),
            ],
            'delete_blocked' => $rsvps->isNotEmpty() ? StoreEvents::DELETE_BLOCKED : null,
        ]);
    }
}
