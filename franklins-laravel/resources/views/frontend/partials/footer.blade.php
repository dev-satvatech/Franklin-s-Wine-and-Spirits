{{-- Site footer. --}}
<footer class="site-footer">
  <div class="container">
    <div class="site-footer__grid">
      <div class="site-footer__store">
        {{-- Widget 1: store details from the options table (App\Services\Settings\StoreDetails). --}}
        <p class="site-footer__name">{{ $store['name'] }}</p>
        <div class="site-footer__contact">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
          <address>{!! collect([$store['line_1'], $store['line_2'], $store['city_line']])->filter()->map(fn ($line) => e($line))->implode('<br>') !!}</address>
        </div>
        <a class="site-footer__contact" href="tel:{{ $store['phone_href'] }}">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg>
          <span class="nowrap">{{ $store['phone'] }}</span>
        </a>
        @if ($store['email'])
          <a class="site-footer__contact site-footer__email" href="mailto:{{ $store['email'] }}">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-mail"></use></svg>
            <span>{!! str_replace('@', '<wbr>@', e($store['email'])) !!}</span>
          </a>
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
      {{-- Widget 2: every department that is switched on, with its name and order from the Admin Panel. --}}
      @if ($shopLinks->departments()->isNotEmpty())
        <nav aria-labelledby="footer-departments">
          <h2 class="site-footer__title" id="footer-departments">Departments</h2>
          <ul role="list">
            @foreach ($shopLinks->departments() as $key => $department)
              <li><a href="{{ $shopLinks->url($key) }}">{{ $department->department_name }}</a></li>
            @endforeach
          </ul>
        </nav>
      @endif
      <nav aria-labelledby="footer-important">
        <h2 class="site-footer__title" id="footer-important">Important Links</h2>
        <ul role="list">
          <li><a href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a></li>
          <li><a href="{{ route('policy', 'fulfillment-policy') }}">Fulfillment Policy</a></li>
          <li><a href="{{ route('policy', 'return-and-refund-policy') }}">Return and Refund Policy</a></li>
          <li><a href="{{ route('policy', 'delivery-shipping-claims') }}">Delivery &amp; Shipping Claims</a></li>
          <li><a href="{{ route('policy', 'terms-and-conditions') }}">Terms and Conditions</a></li>
        </ul>
      </nav>
      <nav aria-labelledby="footer-additional">
        <h2 class="site-footer__title" id="footer-additional">Additional Links</h2>
        <ul role="list">
          <li><a href="{{ route('home') }}#visit">Location &amp; Hours</a></li>
          <li><a href="{{ route('home') }}#events">Tastings &amp; Events</a></li>
          <li><a href="{{ route('policy', 'accessibility') }}">Accessibility</a></li>
          <li><a href="{{ route('policy', 'content-claim') }}">Content Claim</a></li>
          <li><a href="{{ route('party') }}">Weddings and Parties</a></li>
        </ul>
      </nav>
    </div>
    <div class="site-footer__bottom">
      <div>
        {{-- The same copyright line as in the emails. --}}
        <p>&copy; {{ now(\App\Services\Settings\StoreSettings::timezone())->year }} {{ $store['name'] }}. All rights reserved.</p>
        <p>You must be 21 or older to order. Valid ID is checked at pickup and delivery.</p>
      </div>
      <ul class="site-footer__payments" role="list" aria-label="Payment cards">
        @foreach (['visa', 'mastercard', 'american-express', 'discover'] as $card)
          <li><x-frontend.payment-icon :name="$card" /></li>
        @endforeach
      </ul>
    </div>
  </div>
</footer>
