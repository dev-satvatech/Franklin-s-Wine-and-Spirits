<section class="card card--flush" aria-labelledby="items-title">
  <div class="card__bar">
    <h2 class="card__title" id="items-title">Items</h2>
    <span class="chip">{{ $o['units'] }} {{ Str::plural('unit', $o['units']) }} · {{ count($o['items']) }} {{ Str::plural('product', count($o['items'])) }}</span>
  </div>
  <ul class="items">
    @foreach ($o['items'] as $item)
      <li class="item">
        <span class="item__img"><img src="{{ $item['image'] }}" alt="" width="48" height="56" loading="lazy"></span>
        <span class="item__text">
          <span class="item__name">{{ $item['name'] }}</span>
          <span class="item__meta">{{ implode(' · ', array_filter([$item['size'], 'UPC '.($item['upc'] ?: '—'), 'POS ID '.($item['posId'] ?: '—')])) }}</span>
        </span>
        <span class="item__qty">{{ $item['unitPrice'] }} × {{ $item['quantity'] }}</span>
        <span class="item__total">{{ $item['total'] }}</span>
      </li>
    @endforeach
  </ul>

  <div class="totals-wrap">
    <dl class="totals">
      <dt>Subtotal</dt><dd>{{ $o['subtotal'] }}</dd>
      @foreach ($o['promos'] as $promo)
        <dt>Promo{{ $promo['code'] ? ' '.$promo['code'] : '' }}</dt><dd>{{ $promo['discount'] }}</dd>
      @endforeach
      @if ($o['delivery'])<dt>Delivery fee</dt><dd>{{ $o['fee'] }}</dd>@endif
      <dt>Tax ({{ $o['taxRate'] }})</dt><dd>{{ $o['tax'] }}</dd>
      <dt class="totals__grand">Total</dt><dd class="totals__grand">{{ $o['total'] }}</dd>
      <dt class="totals__note">Payment</dt><dd class="totals__note">{{ $o['payment']['label'] }}</dd>
    </dl>
  </div>
</section>
