{{-- Asked before switching off an email the store or its customers count on. Filled in by admin-emails.js. --}}
<dialog class="dialog" id="email-off-dialog" aria-labelledby="email-off-title">
  <form method="dialog" class="dialog__form">
    <h2 class="card__title" id="email-off-title">Switch off this email?</h2>
    <p data-off-warning></p>
    <div class="dialog__actions">
      <button type="submit" class="btn btn--secondary" value="">Go back</button>
      <button type="submit" class="btn btn--danger-outline" value="off">Switch off</button>
    </div>
  </form>
</dialog>
