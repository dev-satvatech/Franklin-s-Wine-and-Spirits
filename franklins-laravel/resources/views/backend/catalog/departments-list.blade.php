{{-- The departments. Drawn again when the search or a filter changes. $rows: DepartmentListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'departments'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog">
      <thead>
        <tr>
          <th scope="col">Department</th>
          <th scope="col">Categories</th>
          <th scope="col">Products</th>
          <th scope="col">Sort order</th>
          <th scope="col">Status</th>
          <th scope="col">Added</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a><small>/shop/{{ $row['slug'] }}</small></span></td>
            <td data-label="Categories"><a class="cell-link" href="{{ $row['categoriesUrl'] }}">{{ $row['categories'] }}<span class="sr-only"> categories in {{ $row['title'] }}</span></a></td>
            <td data-label="Products"><a class="cell-link" href="{{ $row['productsUrl'] }}">{{ $row['products'] }}<span class="sr-only"> products in {{ $row['title'] }}</span></a></td>
            <td data-label="Sort order">{{ $row['position'] }}</td>
            <td data-label="Status"><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">Edit<span class="sr-only"> {{ $row['title'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'department'])
