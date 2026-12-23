<h1 class="page-title" tabindex="-1">Delivery &amp; Shipping Claims</h1>

@if ($claims === [])
  <div class="panel account-empty">
    <p>You haven't sent a claim. If something was wrong with a delivery or shipment, tell us and follow our answer here.</p>
    <a class="btn btn--primary" href="{{ route('policy', 'delivery-shipping-claims') }}">Send a claim</a>
  </div>
@else
  <p>Your newest claims are first. <a class="account-action" href="{{ route('policy', 'delivery-shipping-claims') }}">Send a new claim</a></p>
  <div class="panel">
    <table class="order-table">
      <caption class="visually-hidden">Your delivery and shipping claims, newest first.</caption>
      <thead>
        <tr><th scope="col">Claim</th><th scope="col">Date</th><th scope="col">Order</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Action</th></tr>
      </thead>
      <tbody>
        @foreach ($claims as $claim)
          <tr>
            <th scope="row">{{ $claim['title'] }}</th>
            <td data-label="Date">{{ $claim['date'] }}</td>
            <td data-label="Order" class="claim-typed">{{ $claim['order'] }}</td>
            <td data-label="Type">{{ $claim['type'] }}</td>
            <td data-label="Status"><span class="order-status order-status--{{ $claim['statusKey'] }}">{{ $claim['status'] }}</span></td>
            <td class="order-table__action"><a class="btn btn--outline" href="{{ $claim['url'] }}">View<span class="visually-hidden"> {{ strtolower($claim['title']) }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
