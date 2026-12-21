{{-- Short footer for checkout and confirmation. --}}
<footer class="checkout-footer">
  <div class="container checkout-footer__inner">
    <p>© {{ $store['name'] }} · {{ $store['line_1'] }}@if ($store['city_line']), {{ $store['city_line'] }}@endif</p>
    <nav aria-label="Policies">
      <a href="{{ url('/policies/delivery-and-pickup') }}">Delivery and pickup policy</a>
      <a href="{{ url('/privacy') }}">Privacy</a>
      <a href="{{ url('/terms') }}">Terms</a>
    </nav>
    <p>You must be 21 or older to order. Valid ID is checked at pickup and delivery.</p>
  </div>
</footer>
