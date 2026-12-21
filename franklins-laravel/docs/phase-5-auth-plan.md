# Phase 5 plan: customer accounts and login

Status: **proposal, waiting for approval** (decision D045). Nothing in this plan is built yet.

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
- Admin and shop_manager accounts will use the same login, but the admin area stays closed until D012/D013.
- Tests: a feature test for every flow (success, wrong password, rate limit, reset link, expired link,
  verification link, under-21 sign-up rejected).

## Open questions this plan raises

- D045: build approach (A or B).
- D024: OK to design the pages from the existing site style?
- D026: phone required or optional at sign-up?
- P075: email provider.
- `Password::uncompromised()` makes an outside call (no account needed). Allowed?
