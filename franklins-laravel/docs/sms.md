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

## Sending: `/portal/sms-notifications` (`sms.view` to look, `sms.send` to send and change)

- To the ticked subscribers or to everyone subscribed. Unsubscribed numbers are left out when the message is made, and checked again just
  before each text.
- Or to **a phone number** typed with its country code, for example for a test. Any country works. It doesn't have to be a subscriber's and doesn't
  become one, but an unsubscribed number is refused. If such a number replies STOP, it goes on the list as unsubscribed ("Subscribed on: Never").
- "Reply STOP to opt out." is added unless the message says STOP itself.
- The message and its numbers are saved first. The page then asks the server to send a few at a time (20 numbers or 8 seconds), so no queue
  worker is needed. A page that was closed halfway: Sending history, open the message, **Continue sending**. No number is sent to twice.
- Results per number: Waiting, Sending, Sent, Delivered, Failed, Skipped. **Sent means the provider accepted it**; Delivered, that it arrived.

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
| Customer (STOP) | a reply to a text, reported by the provider | only the customer, with the home page form |

A STOP also counts for a number an admin had unsubscribed before; staff then can't resubscribe it any more. The provider
reports it, see below.

## Customer or guest

A number is a Customer when a customer account has the same mobile number, however it is typed there (`SmsCustomers`). It is looked up each
time the list is opened, so it follows accounts made later. "Submitted by customer" is also Yes for someone who was signed in while signing up
with another number; the list then says who. The public form never tells whether a number has an account.

## The provider

An admin chooses it on the Third-Party Integrations page, card **SMS provider**, and fills in its details. They are saved in the `options` table
(`sms_provider`, and `sms_provider_<name>` with the details), encrypted with `APP_KEY`: after changing that key they must be filled in again.
The secret ones are never put in a page again. Saving asks the provider first whether the details work. Each provider keeps its own details, so
changing back needs no typing.

### Twilio

Details: Account SID, Auth Token, and a Twilio number or Messaging Service SID to send from.

Then, once, in the Twilio Console:

1. Paste the card's **Address for replies** at "A message comes in" of the number (Webhook, HTTP POST), or as the incoming webhook of the
   Messaging Service. It uses `APP_URL`, which must be the website's public https address. After changing `APP_URL`, paste the new address.
2. Register the business and its messages (A2P 10DLC for a normal US number, or toll-free verification). US carriers block texts without it.
   For alcohol sellers Twilio wants a 21+ age gate on the website, before any alcohol content and before signing up for texts. It must ask for the
   full date of birth or use an age checking service; yes or no is not enough (Twilio errors 30875, 30456 and 30956). **The website's popup asks yes or no, so this is still open (D087).**
3. Send one text to your own phone, reply STOP, and see that the number is unsubscribed on the SMS notifications page.

Testing with an Indian number: first turn on India in the Twilio Console, under Messaging, Settings, Geo Permissions (otherwise error 21408).
Twilio's guidelines for India forbid texts about alcohol, change the sender's number, and don't support replies, so use a neutral text and
try STOP with a US number.

What it does:

- `POST /webhooks/sms/twilio` takes replies and delivery reports. It has no session or CSRF check; every call must have Twilio's signature, made with
  the Auth Token. A wrong one gets 403.
- STOP and Twilio's other standard words call `SmsSubscriptions::stop()`. Twilio itself answers the customer and blocks the number, so we send no
  reply. A text refused because of an earlier STOP (error 21610) also unsubscribes the number here.
- **After a STOP, signing up again on the website is not enough**: Twilio keeps blocking until the customer texts START to the number. START alone
  doesn't subscribe anyone here, because consent is given with the website's form.
- Other replies are ignored. They can be read in the Twilio Console.
- The account's balance shows in the Send SMS card and on the Third-Party Integrations page. Below $5 (`SmsBalance::LOW`) it warns.
  The page asks for it after loading and after sending; Twilio can be
  a little late with it. A Twilio subaccount has no balance of its own, and the card then says so.
- Delivery reports turn Sent into Delivered or Failed. A website on a developer's computer gets no reports.
- When Twilio refuses the account or asks to wait, sending stops; **Continue sending** goes on with the numbers that were left.

### Another provider

1. Write a class in `app/Services/Sms/Providers` that implements `SmsProvider`: its name, its fields for the Third-Party Integrations page, a check of the details, and
   sending. Use Laravel's HTTP client with a timeout of about 10 seconds. `TwilioProvider` is the example.
2. If it can report replies and deliveries, also implement `SmsReporter`. Its address is then `/webhooks/sms/<name>`. Always check the signature.
   If it can tell the account's balance, implement `ReadsSmsBalance`.
3. Add it to `config/sms.php`. The Third-Party Integrations page shows it by itself.
