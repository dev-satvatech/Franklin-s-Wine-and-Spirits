{{-- One page of products. Drawn again when the search or a filter changes. $rows: ProductListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'products'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog">
      <thead>
        <tr>
          <th scope="col">Product</th>
          <th scope="col">Department</th>
          <th scope="col">Price</th>
          <th scope="col">Stock</th>
          <th scope="col">Tags</th>
          <th scope="col">Status</th>
          <th scope="col">Added</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td class="col-wide">
              <span class="product-cell">
                <img src="{{ $row['image'] }}" alt="" width="40" height="48" loading="lazy">
                <span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a><small>{{ $row['note'] }}</small></span>
              </span>
            </td>
            <td data-label="Department"><span class="cell-stack"><span>{{ $row['department'] }}</span><small>{{ $row['category'] ?? 'No category' }}</small></span></td>
            <td data-label="Price"><span class="cell-stack"><span class="cell-num">{{ $row['price'] }}</span>@if ($row['onSale'])<small>On sale</small>@endif</span></td>
            <td data-label="Stock"><span class="cell-stack"><span class="pay pay--{{ $row['stock']['css'] }}">{{ $row['stock']['text'] }}</span>@if ($row['sizesOut'] > 0)<small>{{ $row['sizesOut'] }} {{ Str::plural('size', $row['sizesOut']) }} out</small>@endif</span></td>
            <td data-label="Tags"><span class="tag-row">@forelse ($row['tags'] as $tag)<x-backend.tag-pill :tag="$tag" />@empty — @endforelse</span></td>
            <td data-label="Status"><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">@can('products.edit') Edit @else View @endcan<span class="sr-only"> {{ $row['title'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'product'])
