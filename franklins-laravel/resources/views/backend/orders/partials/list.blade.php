{{-- One page of orders. Drawn again when a tab or filter changes and after "Next Status". --}}
@if ($orders->isEmpty())
  <div class="empty">
    <strong>No orders here</strong>
    <span>Orders that match this status and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders">
      <thead>
        <tr>
          @can('orders.process')<th scope="col" class="col-check"><input type="checkbox" id="check-all" aria-label="Select all orders"></th>@endcan
          <th scope="col">Order</th>
          <th scope="col">Fulfilment</th>
          <th scope="col">Customer</th>
          <th scope="col">Payment</th>
          <th scope="col">Status</th>
          <th scope="col" class="col-num">Total</th>
          <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($orders as $order)
          @include('backend.orders.partials.row')
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager')
