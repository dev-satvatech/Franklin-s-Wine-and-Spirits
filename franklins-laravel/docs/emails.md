# Emails

Every email has the same layout: logo on white, title on `#f3eff0`, the content, and a footer with the social icons, policy
links, copyright line and website address.

| Part | File in `resources/views` |
|---|---|
| Layout | `components/emails/layout.blade.php` |
| Header, footer | `components/emails/header.blade.php`, `components/emails/footer.blade.php` |
| Button, label and value table | `components/emails/button.blade.php`, `components/emails/rows.blade.php` |
| The whole order: details, products, totals, addresses, customer, payment | `components/emails/order-details.blade.php` |
| Every email: the changed or default words in that layout | `emails/template.blade.php`; without HTML `components/emails/text.blade.php` |
| Ready-made parts | `components/emails/blocks` |
| Laravel's notification emails in that layout | `vendor/notifications/email.blade.php`, `vendor/mail` |

## The Emails page

`/portal/emails` in the Admin Panel (permission `storeback.emails`; the sender and mail server need `storeback.email-settings`). It lists the 25 emails; each has a subject, a title and a text that can be changed.

- **Words** are in `App\Services\Emails\EmailDefaults`. A changed one is saved in the table `email_templates`; a field that is the same
  as the default is stored as null, so "Reset to default" only empties the fields. Resetting never switches an email on or off.
- **On/off:** a switched-off email is not sent, and staff read that where they would send it. The page asks first
  for the order confirmation and the store's new-order email (`EmailTemplate::disableWarning`). The three account emails are always on:
  without them nobody can confirm an address or set a password.
- **Preview and test** use the words on the page, saved or not, with made-up data (`EmailSamples`). A test has `[Test]` in the subject.
- The preview is in a sandboxed frame, so nothing in it can run or open.
- Every form of the Emails pages is sent in the background by `admin-emails.js` (`AdminAjax.send`): a message in the corner says how it went,
  and a wrong field says why. Without JavaScript they are normal forms with a redirect.

### Variables

`{{first_name}}` and the like. Each email has its own list (`EmailTemplate::variables`), and every email has `{{store_name}}`,
`{{store_phone}}`, `{{store_address}}` and `{{website_url}}`. **Ready-made parts** (`EmailTemplate::blocks`), such as `{{order_details}}`, are
only for the text, each on a line of its own; one that doesn't apply to an email is left out.

- They are filled in by name, once. Nothing an admin types is run as PHP or Blade, and `{{...}}` typed by a customer stays as typed.
- Values are escaped. The text keeps only simple formatting (`App\Support\RichText`).
- An unknown variable, or an account email without its button, can't be saved. If saved words can't be used any more after a
  change in the code, the default is sent and the log says so.

## Email settings

The second tab (`MailSettings`, options `mail_*`):

- **Sender** name and address, and the reply address. Empty: those of `.env`, and no reply address. Emails about inquiries and
  claims keep the address that handles them.
- **Mail server (SMTP):** the one in `.env`, or one entered here (owner decision 2026-12-25, D092). Details are stored encrypted with `APP_KEY`.
  The password is never shown again or logged, and an empty password field keeps the saved one only for the same host and username. Saving
  signs in to the server first; details that don't work are not saved. After `APP_KEY` changes the details can't be read: emails go
  through `.env` until they are entered again, and the page says so.
- **Emails to the store** (`StoreSettings`). Order Email (`store_order_email`): new orders, delivery claims and orders that DoorDash brings back; empty: no such emails, and claims
  go to `store_email`. Events / Enquiry Email (`store_events_email`): event inquiries and bookings; empty: they go to `store_email`.

`AppServiceProvider` puts these settings over `config/mail.php` the first time a request uses the mailer. With `MAIL_MAILER=log` and no
server entered, emails are only written to `storage/logs/laravel.log`; the Emails pages say that too.

## The emails

| Emails (`App\Enums\EmailTemplate`) | To | Class |
|---|---|---|
| Order confirmation | customer | `Mail\OrderPlaced` |
| Being packed, Ready for pickup, Packed for delivery, Out for delivery, Picked up, Delivered, Delivery failed, Sending again, Order cancelled, Order refunded | customer | `Mail\OrderStatusChanged` |
| DoorDash: picked up, delivered | customer | `Mail\OrderStatusChanged`, when the order's delivery method is DoorDash |
| DoorDash: cancelled, returning, returned, see `docs/doordash.md` | customer | `Mail\CourierUpdate` |
| Booking confirmed | guest | `Mail\EventRsvpConfirmed` |
| Event changed, Event cancelled | guest | `Mail\EventRsvpUpdated` |
| Note on an event inquiry, Note on a claim, Claim resolved, Claim rejected, see `docs/inquiries.md` | customer | `Mail\InquiryNoteMail` |
| Verify your email | customer | Laravel's `VerifyEmail` with `AccountEmails` |
| Reset your password | customer or staff | Laravel's `ResetPassword` with `AccountEmails` |
| Finish your account (after a guest order) | customer | `Notifications\FinishYourAccount` with `AccountEmails` |
| New web order | store | `Mail\OrderPlaced` (`forStore`) |
| New claim | store | `Mail\DeliveryClaimReceived` |
| DoorDash: returning, returned | store | `Mail\CourierUpdate` |
| New event inquiry | store | `Mail\EventEnquiryReceived` |
| New booking, Booking cancelled | store | `Mail\EventRsvpReceived` |

`EmailSender` sends all but the account emails: it checks the switch and logs a failure. Its answer is `EmailResult`: sent, failed or off.

## Order emails

The confirmation, the store's new-order email and every status email show the whole order with `{{order_details}}`: the same words and
amounts as the order page in My Account (`OrderPresenter::forEmail`), read from the saved order when the email is sent. Status emails also
show the new status in a box at the top.

Product images are small PNG copies, because Outlook doesn't show WebP. Uploaded images get one by themselves (`email`, see
`docs/product-content.md`). A product without its own image has none in the email.

## A new email

1. A case in `EmailTemplate`, with its label, description, group, variables and parts.
2. Its default words in `EmailDefaults` and made-up values in `EmailSamples`.
3. A class that extends `Mail\TemplateMail` and gives the values (`EmailContent`), sent with `EmailSender`.

`EmailTemplatesTest` checks that every email has all three. A ready-made part is a view in `components/emails/blocks`.

## Good to know

- Styles are inline and the layout uses tables, because Outlook and Gmail ignore most other CSS. Colours are those of `styles.css`.
- Text is in Inter where the reader's device has it, otherwise in the same fallback fonts as the website (Outlook: Arial).
- The footer uses the store name and social links of the Settings page. A platform without a link has no icon.
- Images are PNG files in `public/assets/img/email`, because mail apps don't show SVG or WebP. A new social platform needs one there,
  named like its option: `social_facebook` is `facebook.png`, 88 x 88 pixels.
- Mail apps load the images from the website, so they show only when the site has a public address, not from `localhost`.
