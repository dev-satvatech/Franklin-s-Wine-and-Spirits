{{-- One page of delivery and shipping claims. Drawn again when the search or a filter changes. $rows: DeliveryClaimListing's rows. --}}
@if ($rows->isEmpty())
  <div class="empty">
    <strong>No claims here</strong>
    <span>Claims that match this search and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap" data-total="{{ $rows->total() }}">
    <table class="table table--orders table--inquiries">
      <thead>
        <tr>
          @canany(['delivery-claims.manage', 'delivery-claims.delete'])<th scope="col" class="col-check"><input type="checkbox" id="check-all" aria-label="Select everything on this page"></th>@endcanany
          <th scope="col">Claim</th>
          <th scope="col">Customer</th>
          <th scope="col">Order</th>
          <th scope="col">Type</th>
          <th scope="col">Asks for</th>
          <th scope="col">Status</th>
          <th scope="col">Notes</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            @canany(['delivery-claims.manage', 'delivery-claims.delete'])<td class="col-check"><input type="checkbox" class="row-check" value="{{ $row['id'] }}" aria-label="Select claim #{{ $row['id'] }}"></td>@endcanany
            <td data-label="Claim"><span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">#{{ $row['id'] }}</a><small>{{ $row['sent'] }}</small></span></td>
            <td data-label="Customer" class="col-wide"><span class="cell-stack"><span class="cell-strong">{{ $row['name'] }}</span><small>{{ $row['email'] }}</small></span></td>
            <td data-label="Order" class="col-typed">{{ $row['order'] }}</td>
            <td data-label="Type"><span class="cell-stack"><span>{{ $row['type'] }}</span><small>{{ $row['method'] }}</small></span></td>
            <td data-label="Asks for">{{ $row['wants'] ?? '—' }}</td>
            <td data-label="Status"><span class="status status--{{ $row['status']->css() }}">{{ $row['status']->label() }}</span></td>
            <td data-label="Notes">{{ $row['notes'] }}</td>
            <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">View<span class="sr-only"> claim #{{ $row['id'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'claim'])
