{{-- An order whose delivery failed: what happened, and the two ways on. $o: OrderDetails. --}}
<section class="card failed" aria-labelledby="failed-title">
  <div class="failed__text">
    <h2 class="card__title" id="failed-title">Delivery failed</h2>
    <p>{{ $o['failed']['reason'] ? "Reason: {$o['failed']['reason']}" : 'No reason given' }}</p>
    @if ($o['failed']['time'])<p class="info__muted">{{ $o['failed']['by'] ? "Reported by {$o['failed']['by']}, " : '' }}{{ $o['failed']['time'] }}</p>@endif
    @if ($o['driverBooked'])<p class="info__muted">DoorDash has not finished its delivery yet. You can cancel the order once it has.</p>@endif
  </div>
  <div class="failed__actions">
    @can('orders.cancel')
      <button type="button" class="btn btn--danger-outline" @if ($o['canCancel']) data-dialog-open="cancel-dialog" @else disabled @endif>Cancel order</button>
    @endcan
    @if ($o['canSendAgain'])
      <button type="button" class="btn btn--primary" data-dialog-open="send-again-dialog">Send again</button>
    @endif
  </div>
</section>

@if ($o['canSendAgain'])
  <dialog class="dialog" id="send-again-dialog" aria-labelledby="send-again-title">
    <form method="post" action="{{ route('admin.orders.send-again', $o['number']) }}" class="dialog__form" data-once data-ajax="status" data-failed="The order was not changed">
      @csrf
      <h2 class="card__title" id="send-again-title">Send order #{{ $o['number'] }} again?</h2>
      <p>The order goes back to Ready for pickup. Then choose who delivers it in the Delivery card{{ $o['doordash'] ? ', or book another DoorDash driver there' : '' }}. Nothing is booked yet.</p>
      @include('backend.orders.partials.email-customer', ['status' => \App\Enums\OrderStatus::ReadyForPickup, 'delivery' => true, 'again' => true])
      <div class="dialog__actions">
        <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
        <button type="submit" class="btn btn--primary">Send again</button>
      </div>
    </form>
  </dialog>
@endif
