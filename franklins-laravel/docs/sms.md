# Text messages (SMS)

**No SMS provider is connected yet (D006), so nothing can be sent.** Sign-ups are saved; the Admin Panel refuses to send and says why.

## Signing up

The home page's "Get discounts by text" form posts to `/sms/subscribe` (`sms.js`, works without JavaScript too).

- The field formats the number while typing: `(615) 555-0100`. The thank-you message goes after 5 seconds and the empty form comes back.
- US mobile numbers in any format, saved as `+16155550100`. One row per number in `sms_subscribers`.
- The box must be ticked. The wording is `SmsSubscriptions::CONSENT`, and the wording, time, IP address and browser are saved with every
  sign-up. When you change the wording, older sign-ups keep the one they agreed to.
  The Admin Panel doesn't show this record; it is in the table when someone asks for proof.
- A number that unsubscribed can sign up again; its row then holds the new consent.
- The "promotions" box on the Create account page is separate and does not subscribe anyone to texts.

## Sending: `/portal/sms-notifications` (admins only, gate `manage-notifications`)

- To the ticked subscribers or to everyone subscribed. Unsubscribed numbers are left out when the message is made, and checked again just
  before each text.
- "Reply STOP to opt out." is added unless the message says STOP itself.
- The message and its numbers are saved first. The page then asks the server to send a few at a time (20 numbers or 8 seconds), so no queue
  worker is needed. A page that was closed halfway: Sending history, open the message, **Continue sending**. No number is sent to twice.
- Results per number: Waiting, Sending, Sent, Failed, Skipped. **Sent means the provider accepted it**, not that it arrived.

## Templates

The page has the tabs Send SMS (subscribers and the send form), SMS Templates (`#templates`) and Sending history. The first two are one page,
so the selection and a half-written message stay while switching.

A migration adds ten starting templates once: promotions, special offers, discounts, seasonal sales and campaigns. Words in capitals between
brackets, like `[DATE]`, are blanks. A message that still has one is refused, in the page and on the server.

The SMS templates card keeps ready-made messages in `sms_templates`: a title for staff and the text, with search, "last
changed" and sorting. Titles are unique. Choosing one in the Send SMS card puts its text in the message box, where it can be changed for this
message only. If something was already written there, the page asks before replacing it. Sent messages keep their own copy of the text, so
changing or deleting a template never changes the history.

## Unsubscribing

`sms_subscriber_unsubscribed_by` and `_at` hold the last time. They stay saved after signing up again, but the list shows them only while a
number is unsubscribed.

| By | How | Who can undo it |
|---|---|---|
| Admin | "Mark as unsubscribed", for customers who ask in the store or by phone | an admin (Resubscribe), or the customer with the home page form |
| Customer (STOP) | `SmsSubscriptions::stop($phone)` | only the customer, with the home page form |

A STOP also counts for a number an admin had unsubscribed before; staff then can't resubscribe it any more. **Nothing calls `stop()` yet**:
replies can only come in once a provider is connected (P383).

## Customer or guest

A number is a Customer when a customer account has the same mobile number, however it is typed there (`SmsCustomers`). It is looked up each
time the list is opened, so it follows accounts made later. "Submitted by customer" is also Yes for someone who was signed in while signing up
with another number; the list then says who. The public form never tells whether a number has an account.

## Connecting a provider

1. Write a class in `app/Services/Sms/Providers` that implements `App\Services\Sms\SmsProvider`. Use Laravel's HTTP client with a timeout of
   about 10 seconds, and read the credentials with `config('sms.key')`, `config('sms.secret')` and `config('sms.from')`.
2. Add it to `providers` in `config/sms.php`: `'name' => TheClass::class`.
3. In `.env`: `SMS_PROVIDER=name`, `SMS_API_KEY`, `SMS_API_SECRET`, `SMS_FROM`. Then `php artisan config:clear`.
4. Send one text to your own phone first.

Still to build with the provider (P383): a checked address where the provider reports STOP replies, which calls `SmsSubscriptions::stop()`, and delivery reports (matched by
`sms_message_recipient_provider_id`). US providers normally also ask you to register the business and its messages before marketing texts go out.
