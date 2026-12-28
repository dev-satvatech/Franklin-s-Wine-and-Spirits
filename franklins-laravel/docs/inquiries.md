# Inquiries and claims

Built 2026-12-23 (P410–P414, D077). Two forms on the website end up here: Weddings, Parties & Events (`docs/events-form.md`) and
Delivery & Shipping Claims (`docs/policy-pages.md`). Staff answer both in the Admin Panel; customers follow their claims in
My Account, where they can only read.

| | Weddings & Parties | Delivery & Shipping Claims |
|---|---|---|
| Admin Panel | `/portal/event-inquiries` (`admin.event-inquiries.*`) | `/portal/delivery-claims` (`admin.delivery-claims.*`) |
| Model | `EventEnquiry` | `DeliveryClaim` |
| Statuses | Pending, On hold, Confirmed, Completed, Rejected, Spam | Pending, On hold, Resolved, Rejected, Spam |
| Notes | staff only, unless one is emailed | Customer Notes: staff and that customer. Admin Notes: staff only |
| My Account | no | `/account#claims`, `/account/claims/{claim}` |

## Rules

- **Permissions:** weddings and claims each have `view` (open), `manage` (change, notes, notify) and `delete`: `event-inquiries.*`, `delivery-claims.*`.
- **Status:** any status can follow any other. Resolving or rejecting a claim emails the customer (below); no other
  change does, and event inquiries never do.
- **Reason:** resolving or rejecting a claim needs one. The customer reads it on the claim page and in emails sent after it. Moving the claim
  to another status clears it, but the history keeps it. The suggested responses are in `InquiryStatus::suggestedReasons()`.
- **Spam** reads "Closed" for the customer.
- **Two kinds of claim notes** (`InquiryNoteType`, owner request 2026-12-24). Customer Notes show in My Account and in the email when the
  claim is resolved or rejected, and can be emailed. Admin Notes are never shown or emailed to the customer: everything for customers reads
  `DeliveryClaim::customerNotes()`, never `notes()`. The type can't be changed later. Claim notes from before this are Customer Notes,
  because customers could already read them. Notes on event inquiries are all stored as admin notes, and there one can be emailed.
- **Notes** can't be edited or deleted. Each keeps the name and email its writer had then. Customers see staff notes as from the store,
  without a name.
- **Emails** (`Mail\InquiryNoteMail`) hold the note, the status, the reason and what was sent in with the form. Staff send one with the
  checkbox on a new note, or later with Send Email. Replying writes to the store. If sending fails the note is kept and the history says so.
- **Resolved or rejected:** when a claim's status changes to one of these, the customer gets the same email without a new note: status, reason,
  claim details and the Customer Notes (`InquiryNotes::emailDecisions`). Saving another reason for the same status sends nothing. If the email
  fails the status stays, staff see it at once and in the history; a note with the email checkbox sends the reason again.
- **Notify admin** (claims) lists the other admins. They get a notification under Orders, inquiries and bookings at `/portal/notifications`, not an email.
- **Customers** can't add notes, send emails or change anything on their claim page (owner request 2026-12-23). To add something they
  reply to an email or call the store.
- **History** holds the status changes, reasons, emails and notified admins, with who and when. Deleting an inquiry deletes its notes and history.

## The lists

- **Search** suggests up to 6 matches from 3 characters on (`?suggest=1`). They follow the chosen filters. Enter shows all of them in the list.
- **Event date** (weddings only): `?event=today|7d|30d|upcoming|past|custom` with `event_from` and `event_to`, in the store's days.
  `?sort=event_asc` or `event_desc` sorts by it. It is separate from the date the inquiry was sent (`?date=`).
- **Selection:** ticked rows stay ticked while paging and sorting. A new search or filter empties the selection, so nothing is changed that the
  list no longer finds. "Select all" takes everything the search and filters find, on every page (`?ids=1`), at most 500 at a time
  (`InquiryListing::MAX_SELECTED`).
- **Update status** changes all of them or, when something fails, none. Rows that already have the status are left alone, and each change is in the
  history. Resolving or rejecting claims needs one reason for all of them, emails each customer, and takes at most 25 claims at a time
  (`MAX_EMAILED`), because staff wait while the emails go out. After two failures in a row the rest is not tried.
- **Delete** asks first and needs the `delete` permission, as on the detail page.
- The bulk actions need JavaScript; search, filters, sorting and pages don't.

## Whose claim it is

`delivery_claims.user_id` decides who sees a claim, the same way as for guest orders:

1. Sent while signed in: that customer.
2. Sent as a guest with the email of an account that confirmed it: that account.
3. Otherwise nobody sees it in My Account until an account confirms that email address. It joins then (`DeliveryClaimService::join`).

The thank-you message links to the tab. A guest is told to sign in, or to create an account, with the email on the claim. Another
customer's claim is a 404.

## Files

| What | Where |
|---|---|
| Status, notes and emails, notifying admins | `app/Services/Inquiries/` |
| Admin lists, filters and page data | `app/Services/Admin/` (`InquiryListing`, `InquiryFilters`, `InquiryDetails`...) |
| Customer's list and page data | `app/Services/Account/CustomerClaims.php` |
| Views | `backend/inquiries/`, `frontend/account/claims/`, `frontend/account/panels/claims` |
| JavaScript | `admin-inquiries.js` (lists), `admin-inquiry.js` (page); the claim page in My Account has none. Everything also works without it |
| Tests | `Backend/InquiriesTest.php`, `Frontend/AccountClaimsTest.php` |
