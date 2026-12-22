<h1 class="page-title" tabindex="-1">Orders</h1>

@if ($orders->isEmpty())
  <div class="panel account-empty">
    <p>You haven't placed an order yet. Orders you place while signed in show here.</p>
    <a class="btn btn--primary" href="{{ route('shop') }}">Start shopping</a>
  </div>
@else
  <div class="panel">
    <table class="order-table" data-orders-page="{{ $orders->currentPage() }}">
      <caption class="visually-hidden">Your orders, newest first. Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}.</caption>
      <thead>
        <tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col">Total</th><th scope="col">Action</th></tr>
      </thead>
      <tbody>
        @foreach ($orders as $order)
          <tr>
            <th scope="row">{{ $order['number'] }}</th>
            <td data-label="Date">{{ $order['date'] }}</td>
            <td data-label="Status"><span class="order-status order-status--{{ $order['statusKey'] }}">{{ $order['status'] }}</span></td>
            <td data-label="Total">{{ $order['total'] }}</td>
            <td class="order-table__action"><a class="btn btn--outline" href="{{ $order['url'] }}">View<span class="visually-hidden"> order {{ $order['number'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @include('frontend.shop.pagination', ['paginator' => $orders, 'link' => fn (int $page) => \App\Services\Account\AccountPage::url('orders', $page > 1 ? ['page' => $page] : [])])
@endif

@include('frontend.account.partials.google-review')
