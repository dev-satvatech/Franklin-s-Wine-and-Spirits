# Age question (21+)

Every customer page asks "Are you 21 years or older?" before anything else can be used. The Admin Panel does not.

| Part | Where |
|---|---|
| Popup | `resources/views/frontend/partials/age-gate.blade.php`, included by the main layout, so new pages have it too |
| Behaviour | `public/assets/js/age-gate.js` |
| Look | end of `public/assets/css/styles.css` |
| Logo | the one uploaded on the Admin Panel's Settings page (`SiteImages::logo()`) |
| Days a "Yes" counts | `age_check_days` in `config/store.php` (30). A new number also counts for visitors who already answered |

- **Yes** saves the time in the browser's localStorage (`franklins-age-verified-at`). The question comes back when the days are over or
  the saved data is cleared, also on a page that is still open. A browser may clear it sooner: Safari does after 7 days without a visit.
- **No** hides the website and is kept in sessionStorage, so reloading or opening another address in that tab does not ask again.
  A new tab does.
- Escape and a click beside the popup do not close it.
- It is a question, not a proof of age, and it needs JavaScript. The date of birth at checkout and the ID check at pickup and at the
  door stay as they are, checked on the server.
- Twilio wants a full date of birth instead of yes or no before it lets an alcohol seller send texts (D087, `docs/sms.md`).
