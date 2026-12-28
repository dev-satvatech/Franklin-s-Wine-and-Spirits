{{-- One page of categories, subcategories under their parent. Drawn again when the search or a filter changes. $rows: CategoryListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'categories'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog">
      <thead>
        <tr>
          <th scope="col">Category</th>
          <th scope="col">Department</th>
          <th scope="col">Parent category</th>
          <th scope="col">Subcategories</th>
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
            <td @class(['col-wide', 'is-child' => $row['parent']])><span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a><small>{{ $row['path'] }}</small></span></td>
            <td data-label="Department">{{ $row['department'] }}</td>
            <td data-label="Parent category">{{ $row['parent'] ?? '—' }}</td>
            <td data-label="Subcategories">@if ($row['children'] > 0)<a class="cell-link" href="{{ $row['childrenUrl'] }}">{{ $row['children'] }}<span class="sr-only"> subcategories of {{ $row['title'] }}</span></a>@else 0 @endif</td>
            <td data-label="Products"><x-backend.link can="products.view" :href="$row['productsUrl']" class="cell-link">{{ $row['products'] }}<span class="sr-only"> products in {{ $row['title'] }}</span></x-backend.link></td>
            <td data-label="Sort order">{{ $row['position'] }}</td>
            <td data-label="Status"><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">@can('categories.edit') Edit @else View @endcan<span class="sr-only"> {{ $row['title'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'category'])
