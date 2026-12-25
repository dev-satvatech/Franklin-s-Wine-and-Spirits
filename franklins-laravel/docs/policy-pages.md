# Policy and legal pages

`/content-claim`, `/accessibility`, `/terms-and-conditions`, `/privacy-policy`, `/return-and-refund-policy`,
`/fulfillment-policy` and `/delivery-shipping-claims`, all linked in the footer.

- `config/policies.php` lists the pages with their title and search description. The address is the key.
- The text is in `resources/views/frontend/policies/<key>.blade.php`, inside the shared page `frontend/pages/policy`.
  To add a page, add both. After changing `config/policies.php` on a server that caches routes or config, clear them.
- The text was copied word for word from the existing website on 2026-12-23, including its typing mistakes. The Terms'
  "Privacy Policy" link goes to our own page instead of City Hive's copy.

**Fulfillment Policy** is not fixed text: the pickup line shows today's opening hours (Hours & delivery page) and the
delivery areas, fee and minimum come from the Delivery rules (Storeback Setting page), so it always agrees with the checkout. The
existing website shows a Google map with three areas and other fees there (D064).

**Delivery & Shipping Claims** is a form. `DeliveryClaimRequest` checks it, `DeliveryClaimService` saves a row in
`delivery_claims` and emails the store (the Order Email on the Storeback Setting page, or the `store_email` setting when that is empty). A claim
changes no order. If the email fails the row stays, with `delivery_claim_notified_at` empty. 6 tries a minute, spam trap
as on the events form. What happens to a claim after that is in `docs/inquiries.md`.
