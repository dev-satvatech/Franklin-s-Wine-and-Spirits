{{-- How often the coupon was used. $coupon, $usage: CouponDetails::usage() --}}
<dl class="kv kv--rows">
  <div><dt>Used</dt><dd>{{ number_format($coupon->coupon_used) }}{{ $coupon->coupon_usage_limit > 0 ? ' of '.number_format($coupon->coupon_usage_limit) : '' }}</dd></div>
  <div><dt>Orders with it</dt><dd>{{ number_format($usage['orders']) }}</dd></div>
  <div><dt>Discount given</dt><dd>{{ $usage['discount'] }}</dd></div>
</dl>
@if ($usage['latest'] === [])
  <p class="settings-text">No order has used it yet.</p>
@else
  <h3 class="scope-title">Latest orders</h3>
  <ul class="plain-list plain-list--rows">
    @foreach ($usage['latest'] as $use)
      <li><span class="cell-stack"><x-backend.link can="orders.view" :href="$use['url']">Order {{ $use['number'] }}</x-backend.link><small>{{ $use['customer'] }} · {{ $use['placed'] }}</small></span><span>−{{ $use['discount'] }}</span></li>
    @endforeach
  </ul>
@endif
