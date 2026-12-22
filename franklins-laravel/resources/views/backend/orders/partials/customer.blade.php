<section class="card" aria-labelledby="customer-title">
  <div class="card__head">
    <h2 class="card__title" id="customer-title">Customer</h2>
    <a class="card__link" role="link" aria-disabled="true" title="Coming later">View profile</a>
  </div>
  <div class="person">
    <span class="person__avatar" aria-hidden="true">{{ $o['person']['initials'] }}</span>
    <span class="person__text">
      <span class="person__name">{{ $o['customer'] }} <a class="order-count" href="{{ route('admin.orders.index', ['status' => 'all', 'q' => $o['email']]) }}" title="Orders placed by this customer">({{ $o['person']['orders'] }})</a></span>
      <span class="person__meta">{{ $o['person']['since'] }} · {{ $o['person']['orders'] }} {{ Str::plural('order', $o['person']['orders']) }}</span>
    </span>
  </div>
  <div class="contact">
    <a href="mailto:{{ $o['email'] }}"><x-backend.icon name="mail" />{{ $o['email'] }}</a>
    <a href="tel:{{ $o['phoneHref'] }}"><x-backend.icon name="phone" />{{ $o['phone'] }}</a>
  </div>
  <div class="mini-stats">
    <div><span>Total spent</span><strong>{{ $o['person']['spent'] }}</strong></div>
    <div><span>Average order</span><strong>{{ $o['person']['average'] }}</strong></div>
    <div><span>Last order</span><strong>{{ $o['person']['last'] }}</strong></div>
    <div><span>Store credit</span><strong>—</strong></div>
  </div>
</section>
