# Ratings and reviews

Built 2026-12-22 (P298). Table: `product_reviews`. Code: `App\Services\Reviews\ProductReviews`.

## Rules

- Everyone can read reviews. They show at once; there is no approval step, because there is no admin panel yet.
- Writing needs sign-in, a confirmed email and an order with any size of the product that isn't cancelled. Orders stay
  "received" until staff screens exist, so "completed" can't be required yet.
- One review per customer per product, enforced by a unique key. After that the button is "Edit Review", which changes
  only the customer's own review. An edit doesn't ask for the order again.
- 1 to 5 stars, with an optional comment of up to 2,000 characters. The name shown is the first name and last initial.
- Averages and counts are worked out from the table on every page. Hidden reviews are never shown or counted, and stay
  hidden when edited. Products without reviews show no stars on cards.

## Routes

| Route | What |
|---|---|
| `GET /product/{slug}/reviews?page=2` | a page of reviews (JSON with HTML for `product.js`, else a redirect) |
| `GET /product/{slug}/review` | sends signed-out visitors to sign in, then back to the open form |
| `POST`, `PUT /product/{slug}/review` | write, edit |

`product.js` sends the form in the background and replaces the reviews section. Without JavaScript the pages reload.

## Hiding a review until there is an admin panel

```bash
php artisan tinker --execute="App\Models\ProductReview::whereKey(12)->update(['product_review_status' => 'hidden']);"
```

## Tests

`tests/Feature/Frontend/ProductReviewTest.php`.
