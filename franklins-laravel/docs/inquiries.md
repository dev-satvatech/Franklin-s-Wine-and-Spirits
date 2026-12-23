# Inquiries and claims

Built 2026-12-23 (P410–P414, D077). Two forms on the website end up here: Weddings, Parties & Events (`docs/events-form.md`) and
Delivery & Shipping Claims (`docs/policy-pages.md`). Staff answer both in the Admin Panel; customers follow their claims in
My Account.

| | Weddings & Parties | Delivery & Shipping Claims |
|---|---|---|
| Admin Panel | `/portal/event-inquiries` (`admin.event-inquiries.*`) | `/portal/delivery-claims` (`admin.delivery-claims.*`) |
| Model | `EventEnquiry` | `DeliveryClaim` |
| Statuses | Pending, On hold, Confirmed, Completed, Rejected, Spam | Pending, On hold, Resolved, Rejected, Spam |
| Notes | staff only, unless one is emailed | staff and the customer; the customer sees all of them |
| My Account | no | `/account#claims`, `/account/claims/{claim}` |

## Rules

- **Permissions:** all staff can open, change, add notes and notify (gate `manage-inquiries`); only admins can delete (`delete-inquiries`).
- **Status:** any status can follow any other. Changing one does not email the customer; a note can.
- **Reason:** resolving or rejecting a claim needs one. The customer reads it on the claim page and in emails sent after it. Moving the claim
  to another status clears it, but the history keeps it. The suggested responses are in `InquiryStatus::suggestedReasons()`.
- **Spam** reads "Closed" for the customer, who then can't add notes.
- **Notes** can't be edited or deleted. Each keeps the name and email its writer had then. Customers see staff notes as from the store,
  without a name.
- **Emails** (`Mail\InquiryNoteMail`) hold the note, the status, the reason and what was sent in with the form. Staff send one with the
  checkbox on a new note, or later with Send Email. Replying writes to the store. A customer who asks for a copy of their own
  note gets it at their account's address, never at an address typed on the form. If sending fails the note is kept and the history says so.
- **Notify admin** (claims) lists the other admins. They get a notification under Orders and claims at `/portal/notifications`, not an email.
- **A customer's note** notifies nobody. The claims list shows "Customer wrote last".
- **History** holds the status changes, reasons, emails and notified admins, with who and when. Deleting an inquiry deletes its notes and history.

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
| JavaScript | `admin-inquiries.js` (lists), `admin-inquiry.js` (page), `claim.js` (My Account). Everything also works without it |
| Tests | `Backend/InquiriesTest.php`, `Frontend/AccountClaimsTest.php` |
