# Tastings & Events

The store's own events (tracker P465 to P468). Not to be confused with the Weddings, Parties & Events enquiry form (`docs/events-form.md`).
Nothing is paid on the website: a price is only shown, and a booking is not an order.

People read "booking" everywhere (owner request 2026-12-25, P471). In code, the database and addresses the same thing is called RSVP.

## On the website

| Address | What |
|---|---|
| `/events` | Upcoming events as a list, 10 per page, or as a calendar with `?view=calendar&month=2027-01` |
| `/events/{slug}` | One event, with the "Book Event" card below its content while it takes bookings |
| `/events/rsvp/{id}/cancel` | Signed link from the confirmation email. The page asks first; only its button cancels |

- Filters (`App\Services\Events\EventFilters`): type (several), when (list only), price, and "Open for booking" (only while the main switch is
  on). They are all in the address. `events.js` applies them without reloading; without JavaScript there is a "Show events" button.
- Drafts are never shown. A cancelled event stays, marked as cancelled. A past event leaves the list but stays in its month of the
  calendar. An event without an end is over when its day is.
- On phones the calendar marks the days, and the month's events are listed below it.
- The home page shows the next three published events. Without any, the section is hidden.
- Price: empty shows nothing, 0 shows "Free", an amount shows "per person" and "Pay at the store".

## In the Admin Panel

Events > Tastings & Events (`/portal/events`): list, calendar and settings. Permissions: `events.view`, `.create`,
`.edit`, `.delete`, `.guests` and `.settings`; without `.edit` an event can be read but not changed. Filters: search, type, status, price, RSVP, and in the list also dates and sorting. "Duplicate" fills in a new draft with
the same details and image.

- A new event's slug is made from its title and date.
- Start, end and Event Location are required. The location starts as the store's address. Events saved before without an end or a location
  still work; the form asks for them at the next save.
- The Status switch is Published or Draft. A published event is cancelled, and published again, with the button in its own card. Saving the
  form never changes that.
- An event with guests can't go back to draft or below the seats taken. One with RSVPs, also cancelled ones, can't be deleted: cancel it.

## RSVP

The form shows when all of these are true: the main switch on the Settings tab is on (it is until an admin turns it off), the event's own
switch is on (off at first), the event is published and it has not started.

- No account needed. Name, email, phone, number of people, and a tick that everyone is 21 or older. One RSVP per email address and event.
- "Event Seats Count" is optional; without it there is no limit. Seats are counted while the event's row is locked, so the last one can't
  go twice.
- "Max Seats per Booking" can't be more than the seats count. Empty: one booking can take all seats, or 20 when there is no seats count
  either (`StoreEvent::seatsPerBooking`). Staff may add larger groups by hand, as long as the seats are there. There is no waiting list.
- `event-book.js` sends the form in the background and swaps the card for the thank-you; without JavaScript it is a normal form. In the
  Admin Panel `admin-events.js` does the same for the Guests card and the email buttons.
- Guests cancel with the link in their email while "Bookings Cancellable" on the Settings tab is on (it is until an admin turns it off) and
  the deadline has not passed: so many minutes before the event's start time, 2880 (2 days) at first, 0 means until it starts. After that the page and the
  emails say to call the store. The rule is `EventRsvps::guestCanCancel`; staff can always cancel. One deadline counts for all events.
- The form is limited to 6 tries a minute and has a spam trap.
- Staff can add a booking taken by phone (email optional), change its number of guests and cancel it. The last two send no email. More
  guests must fit in the places; fewer is always possible.

- The Guests card has a search by name, email or phone, once there is a booking (`GuestSearch`). Suggestions show while typing, as in the
  other lists: choosing one goes to that booking, and Enter leaves only what was found in the list. "Export CSV" always has every booking.
- "Export CSV" on the Guests card (`GuestListExport`) downloads the list as it is there, cancelled bookings last, with times in the store's
  zone. It needs the permission `events.export` next to `events.guests`; Admins start with it, shop managers and staff don't.

## Emails

| Email | To | When |
|---|---|---|
| `EventRsvpConfirmed` | guest | after an RSVP, with the cancel link and its deadline while the guest can cancel |
| `EventRsvpReceived` | Events / Enquiry Email from the Email settings tab | after an RSVP on the website, and when a guest cancels |
| `EventRsvpUpdated` | guests | only when staff press "Email the guests" after the time, place or status changed |

Their words and on/off switches are on the Emails page (`docs/emails.md`). An email that fails is logged and never undoes the RSVP. "Email the guests" sends 10 per request and the page asks for the rest.
`store_event_changed_at` and `store_event_rsvp_emailed_at` say who still has to hear about a change.

Staff also get notifications in the Admin Panel about new, changed and cancelled bookings; admins choose who on the Notification types page
(`docs/notifications.md`).

## Test events

`php artisan db:seed --class=SampleEventSeeder` adds ten test events, one per scenario, dated around today. They are not part of
`php artisan migrate` or a plain `db:seed`, and are skipped in production unless `SEED_DUMMY_DATA=true`. Running it again adds only the
missing ones. They have no guests, so an admin can delete each one under Events (one that got an RSVP since can only be cancelled).

## Tests

`tests/Feature/Backend/EventsTest.php`, `tests/Feature/Frontend/EventsPageTest.php`.
