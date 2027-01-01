<dialog class="dialog" id="cancel-dialog" aria-labelledby="cancel-title">
  <form method="post" action="{{ route('admin.orders.cancel', $o['number']) }}" class="dialog__form" data-once data-ajax="status" data-failed="The order was not cancelled">
    @csrf
    <h2 class="card__title" id="cancel-title">Cancel order #{{ $o['number'] }}?</h2>
    <p>This can’t be undone. {{ $o['payment']['state'] === 'Paid' ? 'The payment stays marked as paid until an admin refunds it.' : 'Nothing has been paid, so there is nothing to refund.' }}</p>
    <label for="cancel-reason">Reason (optional, staff only)</label>
    <input id="cancel-reason" name="reason" type="text" maxlength="500">
    @include('backend.orders.partials.email-customer', ['status' => \App\Enums\OrderStatus::Cancelled, 'delivery' => $o['delivery']])
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Cancel order</button>
    </div>
  </form>
</dialog>
