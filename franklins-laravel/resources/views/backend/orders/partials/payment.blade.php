<section class="card" aria-labelledby="payment-title">
  <div class="card__head">
    <h2 class="card__title" id="payment-title">Payment</h2>
    <span class="pill pill--dot pill--{{ $o['payment']['pill'] }}">{{ $o['payment']['state'] }}</span>
  </div>
  <div class="pay-card">
    <x-backend.icon name="card" />
    <span class="cell-stack"><span class="cell-strong">{{ $o['delivery'] ? ($o['method'] === 'doordash' ? 'Pay the store' : 'Pay at door') : 'Pay at pickup' }}</span><small>{{ $o['paidAt'] ? 'Paid '.$o['paidAt'] : 'Cash or card' }} · {{ $o['total'] }}</small></span>
  </div>
  <dl class="kv" data-view>
    <div><dt>Billing address</dt><dd>
      @if ($o['billingSame'] && $o['delivery']) Same as delivery address
      @elseif ($o['billing']) {{ implode(', ', $o['billing']) }}
      @else Not collected for pickup orders
      @endif
    </dd></div>
  </dl>
  @if ($edit = $o['edit'])
    <div class="edit-stack" data-edit hidden>
      <label class="edit-check"><input type="checkbox" name="billing_same" value="1" form="edit-order" data-billing-same @checked($edit['billingSame'])> No separate billing address</label>
      <div data-billing @if ($edit['billingSame']) hidden @endif>
        @include('backend.orders.partials.edit-address', ['prefix' => 'billing', 'address' => $edit['billing']])
      </div>
    </div>
  @endif
</section>
