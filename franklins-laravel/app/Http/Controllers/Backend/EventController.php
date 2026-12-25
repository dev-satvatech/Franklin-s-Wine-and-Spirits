<?php

namespace App\Http\Controllers\Backend;

use App\Enums\StoreEventStatus;
use App\Http\Requests\Backend\Events\SaveEventRequest;
use App\Http\Requests\Backend\Events\SaveEventSettingsRequest;
use App\Models\StoreEvent;
use App\Services\Admin\Catalog\CatalogFilters;
use App\Services\Admin\Catalog\EventListing;
use App\Services\Events\EventMonth;
use App\Services\Events\EventRsvps;
use App\Services\Events\EventSettings;
use App\Services\Events\StoreEvents;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Tastings & Events in the Admin Panel. The lists and forms work like those of the catalog (admin-catalog.js). See docs/events.md. */
class EventController extends CatalogController
{
    private const TABLE = 'backend.events.events-list';

    public function __construct(private readonly EventListing $listing, private readonly EventRsvps $rsvps, private readonly EventSettings $settings) {}

    /** ?view=calendar&month=2027-01 is the calendar, with the same filters as the list. */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->query('view') !== 'calendar' || $request->boolean('suggest')) {
            if ($request->wantsJson()) {
                return $this->list($request, $this->listing, self::TABLE, []);
            }
            $filters = CatalogFilters::fromQuery($request->query(), $this->listing);

            return $this->page($filters, null, self::TABLE, ['rows' => $this->listing->paginate($filters)]);
        }

        $filters = CatalogFilters::fromQuery($request->query(), $this->listing);
        $month = EventMonth::from($request->query('month'));
        $data = ['month' => $month, 'events' => $this->listing->month($filters, $month)];

        return $request->wantsJson()
            ? response()->json(['list' => view('backend.events.calendar', $data)->render()])
            : $this->page($filters, $month, 'backend.events.calendar', $data);
    }

    /** ?date=2027-01-15 comes from the calendar, ?copy=12 from "Duplicate". */
    public function create(Request $request): View
    {
        $copy = is_string($request->query('copy')) && ctype_digit($request->query('copy')) ? StoreEvent::query()->find((int) $request->query('copy')) : null;
        $event = $copy?->replicate(['store_event_slug', 'store_event_starts_at', 'store_event_ends_at', 'store_event_changed_at']) ?? new StoreEvent;
        $event->store_event_status = StoreEventStatus::Draft;
        $date = $request->query('date');
        if (is_string($date) && preg_match('/^20\d{2}-\d{2}-\d{2}$/D', $date)) {
            $event->store_event_starts_at = CarbonImmutable::parse($date.' 12:00', StoreSettings::timezone())->utc();
        }

        return view('backend.events.event', ['event' => $event, 'copy' => $copy, 'rsvpOn' => $this->settings->rsvpEnabled()]);
    }

    public function store(SaveEventRequest $request, StoreEvents $events): JsonResponse|RedirectResponse
    {
        $events->save($event = new StoreEvent, $request->fields(), $request->user(), $request->copyOf());

        return $this->added($request, 'Event added.', route('admin.events.show', $event));
    }

    public function show(StoreEvent $event): View
    {
        return view('backend.events.event', [
            'event' => $event, 'copy' => null, 'rsvpOn' => $this->settings->rsvpEnabled(),
            'rsvps' => $event->guestList(),
            'toTell' => $this->rsvps->toTell($event),
        ]);
    }

    public function update(SaveEventRequest $request, StoreEvent $event, StoreEvents $events): JsonResponse|RedirectResponse
    {
        $events->save($event, $request->fields(), $request->user());

        return $this->saved($request, 'Event saved', $this->parts($event, $event->wasChanged('store_event_status')) + [
            'places' => view('backend.events.partials.places', ['event' => $event, 'rsvpOn' => $this->settings->rsvpEnabled()])->render(),
        ], route('admin.events.show', $event));
    }

    public function cancel(Request $request, StoreEvent $event, StoreEvents $events): JsonResponse|RedirectResponse
    {
        return $this->setCancelled($request, $event, $events, true);
    }

    public function restore(Request $request, StoreEvent $event, StoreEvents $events): JsonResponse|RedirectResponse
    {
        return $this->setCancelled($request, $event, $events, false);
    }

    public function destroy(Request $request, StoreEvent $event, StoreEvents $events): JsonResponse|RedirectResponse
    {
        $events->delete($event, $request->user());

        return $this->deleted($request, 'Event deleted', $this->listing, self::TABLE);
    }

    public function settings(): View
    {
        return view('backend.events.settings', ['settings' => $this->settings]);
    }

    public function updateSettings(SaveEventSettingsRequest $request): JsonResponse|RedirectResponse
    {
        $minutes = $request->validated(EventSettings::CANCEL_MINUTES);
        $this->settings->save($request->boolean(EventSettings::RSVP), $request->boolean(EventSettings::CANCEL), $minutes === null ? null : (int) $minutes, $request->validated(EventSettings::INTRO));
        Log::info('Event settings changed', ['rsvp' => $this->settings->rsvpEnabled(), 'cancel' => $this->settings->cancelEnabled(), 'cancel_minutes' => $this->settings->cancelMinutes(), 'staff' => $request->user()->getKey()]);

        return $this->saved($request, 'Event settings saved', [], route('admin.events.settings'));
    }

    private function setCancelled(Request $request, StoreEvent $event, StoreEvents $events, bool $cancelled): JsonResponse|RedirectResponse
    {
        $events->setCancelled($event, $cancelled, $request->user());

        return $this->saved($request, ($cancelled ? 'Event cancelled' : 'Event published again').($this->rsvps->toTell($event) > 0 ? '. The guests have not been emailed yet' : ''),
            $this->parts($event, true), route('admin.events.show', $event));
    }

    /** What to draw again on the event's page. @return array<string, string> */
    private function parts(StoreEvent $event, bool $statusChanged): array
    {
        $parts = [
            'head' => view('backend.events.partials.head', ['event' => $event])->render(),
            'tell' => view('backend.events.partials.tell', ['event' => $event, 'toTell' => $this->rsvps->toTell($event)])->render(),
        ];

        return ! $statusChanged ? $parts : $parts + [
            'status' => view('backend.events.partials.status', ['event' => $event])->render(),
            'cancel' => view('backend.events.partials.cancel', ['event' => $event])->render(),
            'guests' => view('backend.events.partials.guests', ['event' => $event, 'rsvps' => $event->guestList(), 'rsvpOn' => $this->settings->rsvpEnabled()])->render(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function page(CatalogFilters $filters, ?EventMonth $month, string $content, array $data): View
    {
        return view('backend.events.index', $data + [
            'listing' => $this->listing, 'filters' => $filters, 'content' => $content,
            'calendarFields' => ['view' => $month ? 'calendar' : '', 'month' => $month?->key() ?? ''],
        ]);
    }
}
