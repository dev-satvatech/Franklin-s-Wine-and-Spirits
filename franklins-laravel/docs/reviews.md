# Ratings and reviews

Built 2026-12-22 (P298). Table: `product_reviews`. Code: `App\Services\Reviews\ProductReviews`.

## Rules

- Everyone can read reviews. 3 stars or more show at once; 1 or 2 stars wait until an admin approves them (owner request
  2026-12-23, `ProductReviews::SHOWN_FROM`). Changing a review with 1 or 2 stars makes it wait again.
- Writing needs sign-in, a confirmed email and an order with any size of the product that isn't cancelled. Orders stay
  "received" until staff screens exist, so "completed" can't be required yet.
- One review per customer per product, enforced by a unique key. After that the button is "Edit Review", which changes
  only the customer's own review. An edit doesn't ask for the order again.
- 1 to 5 stars, with an optional comment of up to 2,000 characters. The name shown is the first name and last initial.
- Averages and counts are worked out from the table on every page. Waiting and disabled reviews are never shown or
  counted, and disabled ones stay disabled when edited. Products without reviews show no stars on cards.

## On the product page (changed 2026-12-24, P434)

- One card under the "Ratings and Reviews" title: average, stars and breakdown on the left, reviews on the right, a
  vertical line between them. Below 1024 px they stack and the line is horizontal.
- The 5 latest reviews show first (`ProductReviews::PER_PAGE`; `FIRST` in `product.js` must match). **Load More** adds the
  next 5. When every review is shown the link becomes **Load Less**, which goes back to the latest 5. With 5 or fewer
  there is no link.
- Write a Review / Edit Review and its form are below the reviews.
- Without JavaScript, Load More opens `/product/{slug}?reviews=2` with the 10 latest reviews, and so on.

## Routes

| Route | What |
|---|---|
| `GET /product/{slug}/reviews?page=2` | the five reviews of that page (JSON with HTML for `product.js`, else a redirect) |
| `GET /product/{slug}/review` | sends signed-out visitors to sign in, then back to the open form |
| `POST`, `PUT /product/{slug}/review` | write, edit |

`product.js` sends the form in the background and replaces the reviews section. Without JavaScript the pages reload.

## Approving and disabling (Admin Panel, `/portal/reviews`)

Code: `App\Services\Reviews\ReviewModeration`. All staff read the list; only admins change a status.

| Status | Shown as | On the website |
|---|---|---|
| `pending` | Needs approval | No |
| `published` | Published | Yes |
| `hidden` | Disabled | No |

- The page has two tabs. **Site Reviews** holds the reviews of this website and everything described here. **Google Reviews**
  (`?tab=google`) is empty: there is no Google data or connection yet.
- The side menu shows how many reviews need approval.
- An admin can't publish words they have not seen: if the customer changed the review after the list was loaded, the answer asks to
  refresh first.
- Approving doesn't mark the review as "Edited".
- Reviews of 1 or 2 stars from before 2026-12-23 stay published. Filter on "Below 3 stars" to check them.

## Tests

`tests/Feature/Frontend/ProductReviewTest.php`, `tests/Feature/Backend/ReviewModerationTest.php`.
