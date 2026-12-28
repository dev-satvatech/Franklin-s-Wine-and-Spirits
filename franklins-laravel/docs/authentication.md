# Customer accounts and login (Phase 5)

Status: **approved and built** (2026-12-21). D045: Laravel's built-in auth. Owner answers the same day:
- D024: pages use the existing site's design.
- D026: phone number optional, no phone verification for now; email verification required.
- Email: SMTP through the client's business email provider, entered in the Admin Panel or in `.env` (README 2.5, D092).
- No breached-password API: a local common-password list is used instead.

The sections below are the plan as approved, followed by "As built".

## What Phase 5 covers

Tracker items P067–P081: register, log in, log out, forgot password, reset password, email verification,
phone verification, rate limits and validation, all tested.

Guest checkout stays the default (handover value, D022). An account is optional and only adds saved
addresses, wishlists and order history later.

## Decision 1: how to build it (P067, P068)

| Option | What it means | Packages added |
|---|---|---|
| **A. Laravel's built-in auth (recommended)** | Small controllers we write ourselves, using Laravel's own `Auth`, password reset broker, `MustVerifyEmail`, `RateLimiter` and Form Requests. Every step is visible in our own code. | none |
| B. Laravel Fortify | Fortify supplies the login, register and reset routes and logic; we only write the Blade pages. Version 1.45 supports Laravel 13. | `laravel/fortify`, plus its two-factor and passkey libraries (`pragmarx/google2fa`, `bacon/bacon-qr-code`, `laravel/passkeys`) that we would not use yet |

Laravel's starter kits (Breeze and the newer kits) are not options: they need Node.js and Vite, which this
project does not use.

Why A: the pages are our own Blade designs either way, so Fortify would save only a handful of short
controllers, and it brings in libraries for features nobody has asked for. Built-in auth keeps the code easy to
follow while you learn Laravel. If two-factor login is wanted later, Fortify can still be added then.

## Decision 2: page designs (D024)

The HTML site has no login, register, password reset or account pages. Proposal: build them with the existing
site's layout, form fields and buttons (the same styles as the checkout form in `styles.css`), so they match the
site without new CSS frameworks. You review them in the browser before they are marked done.

## Decision 3: email (P075, P076)

Until a provider is chosen, emails (verification and password reset) are written to the log file
(`MAIL_MAILER=log`), so nothing is sent. Choosing a provider (for example SMTP from the hosting account, or a
service such as Postmark or Amazon SES) is a separate decision; switching later is only `.env` settings.

## Decision 4: phone verification (P077, P078, D026)

Phone verification needs an SMS provider and a decision on whether it is required at sign-up. Proposal:
**build everything else first**, keep the phone number optional, and do phone verification once the provider
is chosen. Codes will be stored hashed and expire (CLAUDE.md §8).

## How it will work (option A)

| Page | URL (proposed) | Notes |
|---|---|---|
| Register | `/register` | first name, last name, email, password, date of birth (21+ check, D021), optional phone, promotions consent |
| Log in | `/login` | email + password, "remember me" |
| Log out | `POST /logout` | |
| Forgot password | `/forgot-password` | always shows the same message, so it never reveals whether an email has an account |
| Reset password | `/reset-password/{token}` | link expires after 60 minutes (Laravel default) |
| Verify email | `/email/verify` and the signed link | |
| Account | `/account` | placeholder page for signed-in customers; content waits for D029 |

- Code: `app/Http/Controllers/Frontend/Auth/*`, `app/Http/Requests/Frontend/Auth/*`, views in
  `resources/views/frontend/auth`, routes in `routes/frontend.php`.
- Security: passwords hashed (already set on the `User` model), session regenerated on login, CSRF on every
  form, login limited to 5 tries per minute per email and IP, password rules min 8 characters and not in known
  data breaches (`Password::uncompromised()` needs an outbound call to the Have I Been Pwned range API; if that
  is not allowed, we leave it off).
- Staff sign in to the Admin Panel separately (`docs/admin-panel.md`); their accounts also work on the website.
- Tests: a feature test for every flow (success, wrong password, rate limit, reset link, expired link,
  verification link, under-21 sign-up rejected).

## Open questions this plan raises

- D045: build approach (A or B).
- D024: OK to design the pages from the existing site style?
- D026: phone required or optional at sign-up?
- P075: email provider.
- `Password::uncompromised()` makes an outside call (no account needed). Allowed?

## As built

Every sign-in and failed sign-in is logged, without the password: `docs/admin-panel.md`, "Login logs".

| Step | Route name | Controller | Notes |
|---|---|---|---|
| Create account | `register` | `Frontend\Auth\RegisterController` | `RegisterRequest` validates; `Services\Authentication\CustomerRegistrar` creates the user with role `customer` (never from the form), lowercases the email, stores date of birth and promotions consent time, then fires `Registered` (sends the confirmation email). Signs the customer in and shows "Confirm your email". 10 sign-ups per minute per IP. |
| Sign in | `login` | `Frontend\Auth\LoginController@store` | `LoginRequest::authenticate()`: one message for wrong email or password; 5 failures per email + IP pause sign-in for 60 seconds; a blocked customer is told so after the right password; new session ID after sign-in; "Keep me signed in" uses Laravel's remember cookie. Goes to the page the customer wanted, or `/account`. The checkout page signs in with JSON instead (`docs/checkout.md`). |
| Sign out | `logout` (POST only) | `LoginController@destroy` | Ends the session and issues a new CSRF token. |
| Forgot password | `password.request`, `password.email` | `PasswordResetLinkController` | Same message whether or not the email has an account. 6 requests per minute per IP; Laravel also waits 60 s before emailing the same address again. |
| Reset password | `password.reset`, `password.update` | `NewPasswordController` | Link works for 60 minutes and once. Changing the password signs out every device and confirms the email, because the link came from that inbox. A link staff copied in the Admin Panel does not confirm it (`docs/admin-panel.md`). |
| Confirm email | `verification.notice`, `verification.verify`, `verification.send` | `EmailVerificationController` | Signed link that expires after 60 minutes and only works for the signed-in account it was sent to. |
| Account | `account` | `Frontend\AccountController` | Needs sign-in **and** a confirmed email. See `docs/account.md`. |

### After a password change

Changing the password in My Account, using a reset link and an admin setting a customer's password all go through
`Services\Authentication\PasswordUpdater`. Nothing the account signed in with before works afterwards, on the shop or in the
Admin Panel:

- Its rows in the `sessions` table are deleted, the current device's too.
- Every session also holds a fingerprint of the password it was signed in with. Laravel's `AuthenticateSession`
  (`authenticateSessions()` in `bootstrap/app.php`) compares it on each request, so a session that is left over is signed out on
  its next request. This matters for a browser signed in to the shop and the Admin Panel with two accounts: it has one
  row in `sessions`, listed under only one of them.
- The remember token is new, so "Keep me signed in" cookies stop working.
- An open password reset link stops working.

There are no API or refresh tokens in this project. If Sanctum is added, `PasswordUpdater` is where its tokens must be revoked.

Rules shared by sign-up and reset (`AppServiceProvider`): at least 8 characters, at most 255, and not in
`resources/data/common-passwords.txt` (`App\Rules\NotCommonPassword`, 10,000 common passwords, checked on this
server only). Age: 21 or older on the day of sign-up (`RegisterRequest::MINIMUM_AGE`).

Pages: `resources/views/frontend/auth/*` and `frontend/account/show`, built from the site's own form styles (the
checkout's fields, buttons and error summary) plus a small `public/assets/css/auth.css` loaded only on these
pages. After a failed submit, focus moves to the error summary, and each error links to its field.

Seeded test accounts (`UserSeeder`) are already confirmed, so they can sign in straight away.

A guest's order creates an account too (`CustomerRegistrar::registerGuest`); see `docs/checkout.md`.

Tests: `tests/Feature/Auth/*` (registration, login, password reset, sessions after a password change, email verification) and
`tests/Unit/NotCommonPasswordTest`.

Not built yet: phone verification (optional, waits for an SMS provider) and admin sign-in rules (D012, D013).

## Page design (Phase 10c)

Sign in and Create account show the form beside a brand panel (`auth/partials/aside`, styles in
`public/assets/css/auth.css`); on phones the panel sits under the form. Password fields have a Show/Hide button
(`<x-frontend.field ... :reveal="true">`), added by the page script and hidden without JavaScript; the field is
switched back to a password field before the form is sent.

## Create account without a page reload (Phase 10g)

`public/assets/js/register.js` (loaded only on `/register`) sends the form in the background. The route, CSRF check,
rate limit, `RegisterRequest` and `CustomerRegistrar` are the same as before; the controller answers `201` with
`message` and `redirect` when the request asks for JSON, and still redirects without JavaScript. The page shows
Laravel's own validation messages in the error summary and under each field, plus plain messages for an expired
page (419), too many tries (429) and a lost connection. After sign-up the success message shows for 2.5 seconds,
then "Confirm your email" opens.

The password strength (Weak, Medium, Strong; `password-strength.js`, also used by My Account's Change password) is worked out in the browser from length, kinds of characters,
repeats, runs, common words and the customer's own name and email. It is advice only: a Weak password that meets
the server's rules is still accepted, and the server still refuses the common passwords in its own list.
