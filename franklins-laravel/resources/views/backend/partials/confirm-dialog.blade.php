{{-- The question before a [data-confirm] form is sent, filled in by admin-notifications.js. Needs admin-order.css. --}}
<dialog class="dialog" id="confirm-dialog" aria-labelledby="confirm-title">
  <div class="dialog__form">
    <h2 class="card__title" id="confirm-title"></h2>
    <p>This can’t be undone.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-confirm-no>Go back</button>
      <button type="button" class="btn btn--danger-outline" data-confirm-yes>Delete</button>
    </div>
  </div>
</dialog>
