# My Account

Built 2026-12-22 (P282–P286). It uses `users`, `orders` and its related tables, `user_addresses`, `wishlists` and
`delivery_claims`.

## Addresses (URLs)

| URL | What |
|---|---|
| `/account#dashboard`, `#orders`, `#claims`, `#account-details`, `#addresses`, `#wishlist` | The tabs. `/account/#orders` works too |
| `/account?page=2#orders` | A page of the order history (20 per page) |
| `/account/orders` | Opens the Orders tab (used by the menu and home page) |
| `/account/orders/{number}` | Order Details |
| `/account/claims/{claim}` | A delivery or shipping claim with its notes, see `docs/inquiries.md`. `/account/claims` opens the tab |

All tabs are on one page (`AccountController`, data from `Services\Account\AccountPage`). `account.js` shows the tab
named in the `#hash` and changes the hash when a tab is chosen. The hash never reaches the server, so the sign-in
page copies it to its form address; the browser then keeps it through the redirect after sign-in.

Forms and order pages are sent in the background. The server answers with a message and the new HTML of the tabs that
changed (`RespondsWithPanels`). Without JavaScript every form posts normally and the tabs are listed one below the
other; Logout then has no Yes/No question.

## Rules

- Every route needs sign-in and a confirmed email. Orders, claims, addresses and wishlist entries are looked up through the
  signed-in customer, so another customer's record is a 404. Orders, claims,
  addresses, the wishlist and reviews each have a permission too (`docs/roles-and-permissions.md`). Pages are sent with `no-store`.
- Orders placed while signed in are listed, and guest orders placed with the account's confirmed email. A guest order from
  before the email was confirmed joins when it is. See "Who is checking out" in `docs/checkout.md`.
- Email can't be changed. Date of birth keeps the sign-up rule (a real date, 21 or older).
- A password change needs the current password (6 tries a minute). It signs the customer out on every device,
  this one too, and leads to the sign-in page with a message. See "After a password change" in `docs/authentication.md`.
- One billing address, which can be edited but not deleted. Any number of shipping addresses; one is always the
  default (the first one saved, until another is chosen). US addresses only (`config/us_states.php`).
- The wishlist holds product sizes. Price and stock are today's BottlePOS values. A product no longer sold stays
  listed as "No longer available".

## Wishlist hearts (P299)

- Every product card has a heart, and product pages have the same one. `main.js` posts the card hearts in the
  background and `product.js` the product page heart. Without JavaScript they are normal forms.
- Signed-out shoppers see empty hearts. Choosing one shows "Login required to add items to your wishlist." with a Login
  link and a close button (P301), and they stay on the page. After signing in through that link they are back on the
  same page; the product is not saved by itself. Without JavaScript the heart opens the login page directly.
  A customer whose email isn't confirmed is sent to the confirm-email page.
- A card stands for a whole product. Its heart saves the size whose price is on the card, is filled when any size is
  saved, and when filled removes every saved size (`DELETE /account/wishlist/products/{family}`). The heart on a
  product page is for the chosen size only.
- Which hearts are filled is read with one query per page (`WishlistService::savedProducts`), apart from the card data,
  which is the same for every visitor.

## Google review link

The link shows in a box on the Orders tab and Order Details. It opens in a new tab. The address is `google_review_url` in `config/store.php`. The `store_google_review_url` setting in the options
table replaces it when filled in:

```bash
php artisan tinker --execute="app(App\Services\Settings\OptionService::class)->set('store_google_review_url', 'https://...');"
```

## Tests

`tests/Feature/Frontend/AccountTest.php`, `AccountClaimsTest.php` and `WishlistHeartTest.php`.
