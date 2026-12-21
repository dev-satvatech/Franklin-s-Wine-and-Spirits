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
      </div>
      <nav aria-labelledby="footer-shop">
        <h2 class="site-footer__title" id="footer-shop">Shop</h2>
        <ul role="list">
          <li><a href="{{ route('shop.department', 'wine') }}">Wine</a></li>
          <li><a href="{{ route('shop.department', 'spirits') }}">Spirits</a></li>
          <li><a href="{{ route('shop.department', 'beer') }}">Beer</a></li>
          <li><a href="{{ route('shop.department', 'thc') }}">THC &amp; Hemp</a></li>
          <li><a href="{{ route('shop.department', 'extras') }}">Extras</a></li>
          <li><a href="{{ route('new-arrivals') }}">New Arrivals</a></li>
          <li><a href="{{ url('/deals') }}">Deals</a></li>
        </ul>
      </nav>
      <nav aria-labelledby="footer-account">
        <h2 class="site-footer__title" id="footer-account">Your account</h2>
        <ul role="list">
          <li><a href="{{ route('login') }}">Sign in</a></li>
          <li><a href="{{ url('/account/orders') }}">Order history</a></li>
          <li><a href="{{ url('/account/notifications') }}">Notifications</a></li>
        </ul>
      </nav>
      <nav aria-labelledby="footer-info">
        <h2 class="site-footer__title" id="footer-info">Store info</h2>
        <ul role="list">
          <li><a href="{{ route('home') }}#visit">Location &amp; hours</a></li>
          <li><a href="{{ route('home') }}#events">Tastings &amp; events</a></li>
          <li><a href="{{ route('party') }}">Weddings and parties</a></li>
          <li><a href="{{ url('/policies/delivery-and-pickup') }}">Delivery and pickup policy</a></li>
          <li><a href="{{ url('/policies/returns') }}">Returns and refunds</a></li>
        </ul>
      </nav>
    </div>
    <div class="site-footer__bottom">
      <p>You must be 21 or older to order. Valid ID is checked at pickup and delivery.</p>
      <ul class="site-footer__legal" role="list">
        <li><a href="{{ url('/terms') }}">Terms</a></li>
        <li><a href="{{ url('/privacy') }}">Privacy</a></li>
        <li><a href="{{ url('/accessibility') }}">Accessibility</a></li>
      </ul>
    </div>
  </div>
</footer>
