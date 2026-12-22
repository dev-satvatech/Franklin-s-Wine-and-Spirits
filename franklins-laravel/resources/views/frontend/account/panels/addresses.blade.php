<h1 class="page-title" tabindex="-1">Addresses</h1>

<section aria-labelledby="billing-title">
  <h2 class="account-section-title" id="billing-title">Billing address</h2>
  @if ($billing)
    @include('frontend.account.addresses.card', ['address' => $billing])
  @else
    <div class="panel account-empty">
      <p>You haven't saved a billing address.</p>
      <a class="btn btn--primary" href="{{ route('account.addresses.create', 'billing') }}" data-address-form>Add billing address</a>
    </div>
  @endif
</section>

<section aria-labelledby="shipping-title">
  <div class="account-section-head">
    <h2 class="account-section-title" id="shipping-title">Shipping addresses</h2>
    @if ($shipping->isNotEmpty())
      <a class="btn btn--primary" href="{{ route('account.addresses.create', 'shipping') }}" data-address-form>Add shipping address</a>
    @endif
  </div>
  @if ($shipping->isEmpty())
    <div class="panel account-empty">
      <p>You haven't saved a shipping address.</p>
      <a class="btn btn--primary" href="{{ route('account.addresses.create', 'shipping') }}" data-address-form>Add shipping address</a>
    </div>
  @else
    <ul class="address-list" role="list">
      @foreach ($shipping as $address)
        <li>@include('frontend.account.addresses.card', ['address' => $address])</li>
      @endforeach
    </ul>
  @endif
</section>
