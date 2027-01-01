<dialog class="dialog" id="delivery-failed-dialog" aria-labelledby="delivery-failed-title">
  <form method="post" action="{{ route('admin.orders.delivery-failed', $o['number']) }}" class="dialog__form" data-once data-ajax="status" data-failed="The order was not changed">
    @csrf
    <h2 class="card__title" id="delivery-failed-title">Delivery of order #{{ $o['number'] }} failed?</h2>
    <p>The order becomes Delivery failed. Then you can send it again or cancel it.</p>
    <label for="delivery-failed-reason">Reason (optional, staff only)</label>
    <input id="delivery-failed-reason" name="reason" type="text" maxlength="450" placeholder="For example: nobody home, no valid ID">
    @include('backend.orders.partials.email-customer', ['status' => \App\Enums\OrderStatus::DeliveryFailed, 'delivery' => true, 'ticked' => ! $o['driverReturned']])
    @if ($o['driverReturned'])
      <p class="info__muted">The customer was already told that DoorDash brought the order back.</p>
    @endif
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--primary">Mark as failed</button>
    </div>
  </form>
</dialog>
