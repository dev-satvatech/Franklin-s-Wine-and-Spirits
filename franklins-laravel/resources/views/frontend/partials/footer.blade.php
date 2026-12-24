{{-- Site footer. --}}
<footer class="site-footer">
  <div class="container">
    <div class="site-footer__grid">
      <div class="site-footer__store">
        {{-- Widget 1: store details from the options table (App\Services\Settings\StoreDetails). --}}
        <p class="site-footer__name">{{ $store['name'] }}</p>
        <address>{!! collect([$store['line_1'], $store['line_2'], $store['city_line']])->filter()->map(fn ($line) => e($line))->implode('<br>') !!}</address>
        <a class="nowrap" href="tel:{{ $store['phone_href'] }}">{{ $store['phone'] }}</a>
        @if ($store['email'])
          <a class="site-footer__email" href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a>
        @endif
        {{-- Only the platforms with a link (Settings page, Social links). --}}
        @if ($store['social'])
          <ul class="site-footer__social" role="list" aria-label="Follow us">
            @foreach ($store['social'] as $platform)
              <li><a href="{{ $platform['url'] }}" target="_blank" rel="noopener" aria-label="{{ $platform['label'] }} (opens in a new tab)" title="{{ $platform['label'] }}"><x-frontend.social-icon :name="$platform['name']" /></a></li>
            @endforeach
          </ul>
        @endif
      </div>
      <nav aria-labelledby="footer-shop">
        <h2 class="site-footer__title" id="footer-shop">Shop</h2>
        <ul role="list">
          @if ($shopLinks->open('wine'))<li><a href="{{ $shopLinks->url('wine') }}">Wine</a></li>@endif
          @if ($shopLinks->open('spirits'))<li><a href="{{ $shopLinks->url('spirits') }}">Spirits</a></li>@endif
          @if ($shopLinks->open('beer'))<li><a href="{{ $shopLinks->url('beer') }}">Beer</a></li>@endif
          @if ($shopLinks->open('thc'))<li><a href="{{ $shopLinks->url('thc') }}">THC &amp; Hemp</a></li>@endif
          @if ($shopLinks->open('extras'))<li><a href="{{ $shopLinks->url('extras') }}">Extras</a></li>@endif
          @foreach ($shopLinks->added() as $key => $department)
            <li><a href="{{ $shopLinks->url($key) }}">{{ $department->department_name }}</a></li>
          @endforeach
          <li><a href="{{ route('new-arrivals') }}">New Arrivals</a></li>
          <li><a href="{{ url('/deals') }}">Deals</a></li>
        </ul>
      </nav>
      <nav aria-labelledby="footer-account">
        <h2 class="site-footer__title" id="footer-account">Your account</h2>
        <ul role="list">
          <li><a href="{{ route('login') }}">Sign in</a></li>
          <li><a href="{{ url('/account/orders') }}">Order history</a></li>
          <li><a href="{{ route('notifications') }}">Notifications</a></li>
        </ul>
      </nav>
      <nav aria-labelledby="footer-info">
        <h2 class="site-footer__title" id="footer-info">Store info</h2>
        <ul role="list">
          <li><a href="{{ route('home') }}#visit">Location &amp; hours</a></li>
          <li><a href="{{ route('home') }}#events">Tastings &amp; events</a></li>
          <li><a href="{{ route('party') }}">Weddings and parties</a></li>
          <li><a href="{{ route('policy', 'fulfillment-policy') }}">Fulfillment Policy</a></li>
          <li><a href="{{ route('policy', 'return-and-refund-policy') }}">Return and Refund Policy</a></li>
          <li><a href="{{ route('policy', 'delivery-shipping-claims') }}">Delivery &amp; Shipping Claims</a></li>
        </ul>
      </nav>
    </div>
    <div class="site-footer__bottom">
      <p>You must be 21 or older to order. Valid ID is checked at pickup and delivery.</p>
      <ul class="site-footer__legal" role="list">
        <li><a href="{{ route('policy', 'terms-and-conditions') }}">Terms and Conditions</a></li>
        <li><a href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a></li>
        <li><a href="{{ route('policy', 'accessibility') }}">Accessibility</a></li>
        <li><a href="{{ route('policy', 'content-claim') }}">Content Claim</a></li>
      </ul>
    </div>
  </div>
</footer>
