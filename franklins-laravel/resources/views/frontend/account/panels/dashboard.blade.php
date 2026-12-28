<h1 class="page-title" tabindex="-1">Hello, {{ $user->user_first_name }}</h1>
<p class="account-panel__intro">Welcome to your account. See your orders, keep your details up to date and find the products you saved.</p>

@if (array_intersect_key($tabs, ['orders' => 1, 'wishlist' => 1, 'addresses' => 1]))
<ul class="account-stats" role="list">
  @foreach ([['orders', $user->orders_count, 'Order'], ['wishlist', $user->wishlists_count, 'Wishlist item'], ['addresses', $user->addresses_count, 'Saved address']] as [$tab, $count, $label])
    @continue(! isset($tabs[$tab]))
    <li>
      <a class="panel account-stat" href="{{ \App\Services\Account\AccountPage::url($tab) }}" data-tab-link="{{ $tab }}">
        <span class="account-stat__number">{{ $count }}</span>
        <span>{{ \Illuminate\Support\Str::plural($label, $count) }}</span>
      </a>
    </li>
  @endforeach
</ul>
@endif

<div class="account-cards">
  @isset($tabs['orders'])
  <section class="panel account-card" aria-labelledby="dash-order">
    <h2 class="account-card__title" id="dash-order">Latest order</h2>
    @if ($latest)
      <p><strong>{{ $latest['number'] }}</strong> · {{ $latest['date'] }}</p>
      <p><span class="order-status order-status--{{ $latest['statusKey'] }}">{{ $latest['status'] }}</span></p>
      <p>Total <strong>{{ $latest['total'] }}</strong></p>
      <a class="link-arrow" href="{{ $latest['url'] }}"><span>View order</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
    @else
      <p>You haven't placed an order yet.</p>
      <a class="link-arrow" href="{{ route('shop') }}"><span>Start shopping</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
    @endif
  </section>
  @endisset

  <section class="panel account-card" aria-labelledby="dash-info">
    <h2 class="account-card__title" id="dash-info">Your information</h2>
    <dl class="account-facts">
      <div><dt>Name</dt><dd>{{ $user->user_first_name }} {{ $user->user_last_name }}</dd></div>
      <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
      <div><dt>Phone</dt><dd>{{ $user->user_phone ?: 'Not added' }}</dd></div>
    </dl>
    <a class="link-arrow" href="{{ \App\Services\Account\AccountPage::url('account-details') }}" data-tab-link="account-details"><span>Edit details</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
  </section>
</div>
