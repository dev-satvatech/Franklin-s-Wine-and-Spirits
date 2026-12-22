<section class="card" aria-labelledby="payment-title">
  <div class="card__head">
    <h2 class="card__title" id="payment-title">Payment</h2>
    <span class="pill pill--dot pill--{{ $o['payment']['pill'] }}">{{ $o['payment']['state'] }}</span>
  </div>
  <div class="pay-card">
    <x-backend.icon name="card" />
    <span class="cell-stack"><span class="cell-strong">{{ $o['delivery'] ? 'Pay at door' : 'Pay at pickup' }}</span><small>{{ $o['paidAt'] ? 'Paid '.$o['paidAt'] : 'Cash or card' }} · {{ $o['total'] }}</small></span>
  </div>
  <dl class="kv">
    <div><dt>Billing address</dt><dd>
      @if ($o['billingSame'] && $o['delivery']) Same as delivery address
      @elseif ($o['billing']) {{ implode(', ', $o['billing']) }}
      @else Not collected for pickup orders
      @endif
    </dd></div>
  </dl>
</section>
