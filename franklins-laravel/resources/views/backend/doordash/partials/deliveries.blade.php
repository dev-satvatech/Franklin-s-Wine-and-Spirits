{{-- One page of deliveries. $rows: DoorDashListing::delivery() --}}
@if ($rows->isEmpty())
  <div class="empty">
    <strong>No deliveries here</strong>
    <span>{{ $filters->environment->label() }} deliveries that match this search and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--doordash">
      <thead>
        <tr>
          <th scope="col">Order</th>
          <th scope="col">Customer</th>
          <th scope="col">Status</th>
          <th scope="col">Booked</th>
          <th scope="col">Delivery ID</th>
          <th scope="col">DoorDash cost</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td data-label="Order">
              @if ($row['orderUrl'])<a class="cell-strong" href="{{ $row['orderUrl'] }}">#{{ $row['order'] }}</a>@else<span class="cell-strong">#{{ $row['order'] }}</span>@endif
            </td>
            <td data-label="Customer"><span class="cell-stack"><span>{{ $row['customer'] }}</span><small>{{ $row['phone'] }}</small></span></td>
            <td data-label="Status">
              <span class="cell-stack cell-stack--start">
                <span class="pill pill--dot pill--{{ $row['status']->pill() }}">{{ $row['status']->label() }}</span>
                @if ($row['trackUrl'] && $row['active'])<a class="card__link link-icon" href="{{ $row['trackUrl'] }}" target="_blank" rel="noopener">Track<span class="sr-only"> order #{{ $row['order'] }}</span> <x-backend.icon name="external" /></a>@endif
              </span>
            </td>
            <td data-label="Booked"><span class="cell-stack"><span>{{ $row['bookedDate'] }} {{ $row['bookedTime'] }}</span><small>{{ $row['bookedBy'] ? 'By '.$row['bookedBy'] : '' }}</small></span></td>
            <td data-label="Delivery ID" class="col-id"><a href="{{ $row['url'] }}">{{ $row['externalId'] }}</a></td>
            <td data-label="DoorDash cost"><span class="cell-stack"><span>{{ $row['cost'] }}</span>@if ($row['tip'])<small>Tip {{ $row['tip'] }}</small>@endif</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'delivery'])
