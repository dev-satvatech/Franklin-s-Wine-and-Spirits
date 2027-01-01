# Notifications

Text messages to customers are in `docs/sms.md`. Here: three separate things. Each has its own permission (`notifications.announcements`, `.website`, `.types`), which only admins start with. Every staff member reads their own,
and is only notified about pages they may open.

| What | For | Page | Managed at |
|---|---|---|---|
| Website notifications | everyone | `/notifications` | `/portal/site-notifications` |
| Orders, event bookings and inquiries | staff | `/portal/notifications` and the bell | `/portal/notification-types` |
| Announcements | staff | top of every Admin Panel page, history at `/portal/notifications?tab=announcements` | `/portal/announcements` |

"Staff" are the accounts that can sign in to the Admin Panel: admins and shop managers. There is no separate "staff" role; if one
is added to `User::STAFF_ROLES`, add its name to `NotificationTypes::ROLE_LABELS`.

## Website notifications

- Title, description (up to 600 characters), optional link and optional image (JPG, PNG, WebP, up to the size on the Storeback Setting page, 5 MB at first; the server's own
  `upload_max_filesize` may be lower). Text only, no HTML.
- A link is a page of this site (`/deals`) or an `http(s)` address.
- Hidden ones are not on the website. Publishing one again gives it a new date, so it moves to the top.
- "Load More" adds 9 at a time (`SiteNotifications::PER_LOAD`) through the same address with `?cursor=`. Without JavaScript it is a
  normal link to the next ones.
- The image is in the media library, collection `image`, with one 800 px WebP copy. Its address follows
  the one the visitor uses, whatever `APP_URL` says. Laravel sends the file itself while `public/storage` is missing;
  `php artisan storage:link` is still better, because then the web server does it.

## Order activity

`OrderPlacer`, `OrderEditor` and `OrderWorkflow` fire `App\Events\OrderActivity` after the change is saved.
`App\Listeners\NotifyStaffAboutOrder` sends it to the people chosen for that type, through Laravel's notifications (database channel,
table `notifications`). A failure is logged and never stops the order. Nothing is emailed; the store's new-order email is unchanged.

| Type | Fired when | At first sent to |
|---|---|---|
| Order created | an order is placed on the website | admins, shop managers |
| Order updated | Edit order is saved with a change | admins, shop managers |
| Order status changed | an order moves to its next step | nobody (off) |
| Delivery failed | staff mark a delivery as failed; DoorDash's have the next two types | admins, shop managers |
| DoorDash delivery cancelled | DoorDash cancels a delivery | admins, shop managers |
| DoorDash order coming back | the driver returns the order, and again when it is back | admins, shop managers |
| Order cancelled | staff cancel an order | admins, shop managers |
| Order refunded | an admin records a refund | admins |

- The types are in `App\Enums\OrderNotificationType` and, for the sections below, `BookingNotificationType`
  and `PartyInquiryNotificationType`; `NotificationTypes::GROUPS` lists them as the sections of the page. A type without a row in `notification_types` uses the values above, so there is
  nothing to seed.
- A type goes to everyone with a chosen role, plus people chosen by name, once each. Someone who is no longer staff gets nothing.
- The person who made the change is notified too. Cancel reasons and the changed fields are not in the text; they are on the order page.
- The bell counts unread ones when a page is opened. It does not check by itself (see P308).

## Event booking activity

On the Notification types page these are under "Tastings & Events bookings".

`EventRsvps` fires `App\Events\EventBookingActivity` after a booking (`docs/events.md`) is saved, and
`App\Listeners\NotifyStaffAboutBooking` sends it. Settings, bell and failures work as for orders. The notification opens the event's guest
list. It has the guest's name, number of guests and the event's date, not their email or phone. The email to the Events / Enquiry Email is
separate and doesn't depend on these settings.

| Type | Fired when | At first sent to |
|---|---|---|
| Event booking created | a guest books on the website, or staff add a booking | admins, shop managers |
| Event booking updated | staff change the number of guests | admins, shop managers |
| Event booking cancelled | a guest or staff cancel a booking | admins, shop managers |

Cancelling a whole event sends none of these: its bookings stay as they are.

## Weddings & Parties inquiries

One type, "Weddings & Parties inquiry", at first sent to admins and shop managers. `EventEnquiryService` sends
`App\Notifications\PartyInquiryReceived` after the form (`docs/events-form.md`) is saved. It has the customer's name, type of event, guests and
date, and opens the inquiry. The email to the Events / Enquiry Email is separate and doesn't depend on this setting.

## Claims that need action

Notify admin on a delivery claim (`docs/inquiries.md`) sends `Notifications\ClaimActionRequested` to the chosen admins. It shows in the same
list and bell as order activity, on the tab Orders, inquiries and bookings, and is not on the Notification types page: staff choose the admins each time.

## Announcements

- Types: Info, Update, Reminder, Warning, Alert (`App\Enums\AnnouncementType`).
- **Show once**: each person sees it on the next page they open, at most three per page. New colleagues don't get older ones.
- **Sticky**: on every Admin Panel page, for all staff, until an admin resolves it (button on the announcement itself, or on
  `/portal/announcements`). Resolving is saved in `staff_announcements.staff_announcement_resolved_at` and counts for everyone. Nobody
  can dismiss or hide one for themselves; a page that is already open shows the change when it is loaded again.
- Resolved ones stay in the history and can be reopened. Deleting one removes it from the history too.
- Who saw what is in `staff_announcement_reads`. Its `dismissed_at` column is left from before 2026-12-23 and is not used.
