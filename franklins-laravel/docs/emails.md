# Emails

Every email has the same layout: logo on white, title on `#f3eff0`, the content, and a footer with the social icons, policy
links, copyright line and website address.

| Part | File in `resources/views` |
|---|---|
| Layout | `components/emails/layout.blade.php` |
| Header, footer | `components/emails/header.blade.php`, `components/emails/footer.blade.php` |
| Button, label and value table | `components/emails/button.blade.php`, `components/emails/rows.blade.php` |
| The whole order: details, products, totals, addresses, customer, payment | `components/emails/order-details.blade.php` |
| Laravel's notification emails in that layout | `vendor/notifications/email.blade.php`, `vendor/mail` |

## The emails

| Email | To | Class | Content |
|---|---|---|---|
| Order confirmation | customer | `Mail\OrderPlaced` | `emails/orders/placed` |
| New web order | store | `Mail\OrderPlaced` (`forStore`) | `emails/orders/placed` |
| Order status changed, delivery failed | customer | `Mail\OrderStatusChanged` | `emails/orders/status` |
| Delivery or shipping claim | store | `Mail\DeliveryClaimReceived` | `emails/orders/claim` |
| Event enquiry | store | `Mail\EventEnquiryReceived` | `emails/events/enquiry` |
| Note on an event inquiry or a claim; a claim was resolved or rejected, see `docs/inquiries.md` | customer | `Mail\InquiryNoteMail` | `emails/inquiries/note` |
| Finish your account (after a guest order) | customer | `Notifications\FinishYourAccount` | the notification itself |
| Verify your email address | customer | Laravel's `VerifyEmail` | Laravel's own words |
| Reset your password | customer or staff | Laravel's `ResetPassword` | Laravel's own words |

## Order emails

The confirmation, the store's new-order email and every status email show the whole order with
`<x-emails.order-details :o="$o" />`, where `$o` is `OrderPresenter::forEmail($order)`: the same words and amounts as the order
page in My Account, read from the saved order when the email is sent. Status emails also show the new status in a box at the top.

Product images are small PNG copies, because Outlook doesn't show WebP. Uploaded images get one by themselves (`email`, see
`docs/product-content.md`). A product without its own image has none in the email.

## A new email

A Mailable's view holds only its title and content:

```blade
<x-emails.layout title="Your title">
  <p style="margin:0 0 16px;">Your text.</p>
  <x-emails.button :url="$url">Open it</x-emails.button>
</x-emails.layout>
```

A notification with a `MailMessage` gets the layout by itself. Its title is the `greeting()`, or the subject when there is none.

## Good to know

- Styles are inline and the layout uses tables, because Outlook and Gmail ignore most other CSS. Colours are those of `styles.css`.
- Text is in Inter where the reader's device has it, otherwise in the same fallback fonts as the website (Outlook: Arial).
- The footer uses the store name and social links of the Settings page. A platform without a link has no icon.
- Images are PNG files in `public/assets/img/email`, because mail apps don't show SVG or WebP. A new social platform needs one there,
  named like its option: `social_facebook` is `facebook.png`, 88 x 88 pixels.
- Mail apps load the images from the website, so they show only when the site has a public address, not from `localhost`.
