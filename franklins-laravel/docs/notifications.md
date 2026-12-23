# Notifications

Three separate things. Only admins manage them (gate `manage-notifications`); every staff member reads their own.

| What | For | Page | Managed at |
|---|---|---|---|
| Website notifications | everyone | `/notifications` | `/portal/site-notifications` |
| Order activity | staff | `/portal/notifications` and the bell | `/portal/notification-types` |
| Announcements | staff | top of every Admin Panel page, history at `/portal/notifications?tab=announcements` | `/portal/announcements` |

"Staff" are the accounts that can sign in to the Admin Panel: admins and shop managers. There is no separate "staff" role; if one
is added to `User::STAFF_ROLES`, add its name to `NotificationTypes::ROLE_LABELS`.

## Website notifications

- Title, description (up to 600 characters), optional link and optional image (JPG, PNG, WebP, up to 5 MB; the server's own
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
| Delivery failed | an order comes back to the store | admins, shop managers |
| Order cancelled | staff cancel an order | admins, shop managers |
| Order refunded | an admin records a refund | admins |

- The types are in `App\Enums\OrderNotificationType`. A type without a row in `notification_types` uses the values above, so there is
  nothing to seed.
- A type goes to everyone with a chosen role, plus people chosen by name, once each. Someone who is no longer staff gets nothing.
- The person who made the change is notified too. Cancel reasons and the changed fields are not in the text; they are on the order page.
- The bell counts unread ones when a page is opened. It does not check by itself (see P308).

## Announcements

- Types: Info, Update, Reminder, Warning, Alert (`App\Enums\AnnouncementType`).
- **Show once**: each person sees it on the next page they open, at most three per page. New colleagues don't get older ones.
- **Sticky**: on every page until the person dismisses it, or an admin resolves it for everyone.
- Resolved ones stay in the history and can be reopened. Deleting one removes it from the history too.
- Who saw and dismissed what is in `staff_announcement_reads`.
