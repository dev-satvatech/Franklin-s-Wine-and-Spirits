<dialog class="dialog" id="refund-dialog" aria-labelledby="refund-title">
  <form method="post" action="{{ route('admin.orders.refund', $o['number']) }}" class="dialog__form" data-once data-ajax="status" data-failed="The refund was not recorded">
    @csrf
    <h2 class="card__title" id="refund-title">Refund order #{{ $o['number'] }}?</h2>
    <p>This records a full refund of {{ $o['total'] }}. It does not move any money, and it can’t be undone.</p>
    <label class="dialog__check"><input type="checkbox" name="refund_given" value="1" required> I have given {{ $o['total'] }} back to the customer</label>
    <label for="refund-reason">Reason (optional, staff only)</label>
    <input id="refund-reason" name="reason" type="text" maxlength="500">
    @include('backend.orders.partials.email-customer', ['status' => \App\Enums\OrderStatus::Refunded, 'delivery' => $o['delivery']])
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Record refund</button>
    </div>
  </form>
</dialog>
