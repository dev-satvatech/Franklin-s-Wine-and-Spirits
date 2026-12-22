<section class="card card--table" aria-labelledby="orders-title">
  <div class="card__head">
    <h2 class="card__title" id="orders-title">Recent orders</h2>
    <a href="{{ route('admin.orders.index', ['status' => 'all']) }}" class="card__link">View all</a>
  </div>
  @if ($recentOrders->isEmpty())
    <div class="empty">
      <strong>No orders yet</strong>
      <span>Orders placed on the website will show up here.</span>
    </div>
  @else
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th scope="col">Order</th>
            <th scope="col">Customer</th>
            <th scope="col">Type</th>
            <th scope="col">Status</th>
            <th scope="col">Total</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($recentOrders as $order)
            <tr>
              <td><span class="cell-stack"><a class="cell-strong" href="{{ $order['url'] }}">#{{ $order['number'] }}</a><small>{{ $order['placed'] }}</small></span></td>
              <td><span class="cell-stack"><span>{{ $order['customer'] }}</span><small>{{ $order['units'] }} {{ Str::plural('item', $order['units']) }}</small></span></td>
              <td>{{ $order['delivery'] ? 'Delivery' : 'Pickup' }}</td>
              <td><x-backend.status :status="$order['status']" /></td>
              <td class="cell-num">{{ $order['total'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
