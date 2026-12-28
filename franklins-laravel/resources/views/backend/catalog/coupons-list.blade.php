{{-- The coupons. Drawn again when the search or a filter changes. $rows: CouponListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'coupons'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog table--coupons">
      <thead>
        <tr>
          <th scope="col">ID</th>
          <th scope="col">Code</th>
          <th scope="col">Discount</th>
          <th scope="col">Minimum order</th>
          <th scope="col">Used</th>
          <th scope="col">Expires</th>
          <th scope="col">Status</th>
          <th scope="col">Added</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td data-label="ID">{{ $row['id'] }}</td>
            <td class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a>@if ($row['description'])<small>{{ Str::limit($row['description'], 90) }}</small>@endif</span></td>
            <td data-label="Discount"><span class="cell-stack"><span>{{ $row['note'] }}</span><small>{{ $row['type'] }}</small></span></td>
            <td data-label="Minimum order"><span class="cell-stack"><span>{{ $row['minimum'] }}</span>@if ($row['maximum'])<small>{{ $row['maximum'] }}</small>@endif</span></td>
            <td data-label="Used"><span class="cell-stack"><span>{{ $row['used'] }}</span><small>{{ $row['limit'] }}</small></span></td>
            <td data-label="Expires" class="col-date"><span class="cell-stack"><span>{{ $row['ends'] }}</span>@if ($row['over'])<small>Past</small>@endif</span></td>
            <td data-label="Status"><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action">
              <div class="row-actions">
                <a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">@can('coupons.edit') Edit @else View @endcan<span class="sr-only"> {{ $row['title'] }}</span></a>
                @include('backend.catalog.partials.row-delete', ['can' => 'coupons.delete', 'url' => $row['deleteUrl'], 'name' => $row['title']])
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'coupon'])
