{{-- One row of the orders list. $order: OrderListing's row. --}}
<tr @class(['is-new' => $order['status'] === \App\Enums\OrderStatus::Received])>
  <td class="col-check"><input type="checkbox" class="row-check" aria-label="Select order #{{ $order['number'] }}"></td>
  <td data-label="Order"><span class="cell-stack"><a class="cell-strong" href="{{ $order['url'] }}">#{{ $order['number'] }}</a><small>{{ $order['placed'] }}</small></span></td>
  <td data-label="Fulfilment"><span class="cell-stack cell-stack--start"><x-backend.fulfilment :delivery="$order['delivery']" /><small>{{ $order['town'] }}</small></span></td>
  <td data-label="Customer"><span class="cell-stack"><span>{{ $order['customer'] }} <a class="order-count" href="{{ route('admin.orders.index', ['status' => 'all', 'q' => $order['email']]) }}" title="Orders placed by this customer">({{ $order['customerOrders'] }})</a></span><small>{{ $order['phone'] }}</small></span></td>
  <td data-label="Payment"><span class="pay pay--{{ $order['payment']['css'] }}">{{ $order['payment']['label'] }}</span></td>
  <td data-label="Status"><x-backend.status :status="$order['status']" /></td>
  <td data-label="Total" class="col-num"><span class="cell-stack"><span class="cell-num">{{ $order['total'] }}</span><small>{{ $order['units'] }} {{ Str::plural('item', $order['units']) }}</small></span></td>
  <td class="col-action">
    <div class="actions">
      <a href="{{ $order['url'] }}" class="btn btn--sm btn--secondary" aria-label="View order #{{ $order['number'] }}">View</a>
      @if ($order['nextAction'])
        <button type="button" class="btn btn--sm btn--secondary" disabled title="Coming later">{{ $order['nextAction'] }}</button>
      @endif
    </div>
  </td>
</tr>
