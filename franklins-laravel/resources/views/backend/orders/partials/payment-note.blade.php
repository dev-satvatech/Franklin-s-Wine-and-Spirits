{{-- An order that DoorDash delivers and that is not paid yet: its drivers take no money. It doesn't stop a booking. $id: of the confirmation, which is there twice at most. --}}
<div class="pay-note" role="note">
  <x-backend.icon name="alert" />
  <div class="pay-note__text">
    <strong>Payment has not been received yet</strong>
    <span>{{ $o['total'] }} is due. DoorDash drivers can’t take payments.</span>
  </div>
  @can('orders.payments')
    <button type="button" class="btn btn--sm btn--secondary" data-dialog-open="{{ $id }}">Payment Received</button>
    <dialog class="dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
      <form method="post" action="{{ route('admin.orders.payment-received', $o['number']) }}" class="dialog__form" data-once data-ajax="payment" data-failed="The payment was not saved">
        @csrf
        <h2 class="card__title" id="{{ $id }}-title">Did you receive {{ $o['total'] }}?</h2>
        <p>Order #{{ $o['number'] }} is then marked as paid, with your name and the time. No money is moved.</p>
        <div class="dialog__actions">
          <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
          <button type="submit" class="btn btn--primary">Payment Received</button>
        </div>
      </form>
    </dialog>
  @endcan
</div>
