# Weddings, Parties & Events form

`/weddings-and-parties` posts to `POST /weddings-and-parties/enquiry` (`party.enquiry`, 6 tries a minute).

1. `public/assets/js/party.js` checks the form, sends it in the background and shows the errors or the
   thank-you message without a reload. Without JavaScript the form posts and the page comes back with the same.
2. `EventEnquiryRequest` checks everything again on the server. The choices (event types, drinks, budgets…)
   are lists on the `EventEnquiry` model, used by both the page and the validation.
3. `EventEnquiryService` saves a row in `event_enquiries`, then emails the store (`EventEnquiryReceived`).
   Replying to that email writes to the customer.
4. The staff chosen on the Notification types page get a notification in the Admin Panel (`docs/notifications.md`).
5. Staff answer it at `/portal/event-inquiries`, see `docs/inquiries.md`.

**Who gets the email:** the Events / Enquiry Email on the Storeback Setting page (Store Settings), or, when that is empty, the `store_email` setting in
the `options` table. Emails follow the normal mail settings: with `MAIL_MAILER=log` they are written to
`storage/logs/laravel.log` and not sent.

**If the email fails** the enquiry is still saved, the error is logged and `event_enquiry_notified_at` stays
empty. To find those: `SELECT * FROM event_enquiries WHERE event_enquiry_notified_at IS NULL`.

The hidden `website` field is a spam trap: anything that fills it in gets the normal answer, but nothing is
saved or sent.
