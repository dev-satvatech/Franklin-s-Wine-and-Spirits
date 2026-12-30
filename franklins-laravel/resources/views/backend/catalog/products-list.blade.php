{{-- One page of products. Drawn again when the search or a filter changes. $rows: ProductListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'products'])
@else
  @can('products.edit')
    {{-- For the ticked rows, whose boxes belong to this form. CSS shows it once a row is ticked. "All" needs the filters in the address, which admin-catalog.js sends. --}}
    <form method="post" action="{{ route('admin.products.bulk') }}" id="product-bulk" class="bulk" data-product-bulk>
      @csrf
      <span class="bulk__count" role="status"><strong data-selected-count>0</strong> selected</span>
      @if ($rows->total() > $rows->count())
        <label class="bulk__all" data-all-matching hidden>
          <input type="checkbox" name="all" value="1"> Select all {{ number_format($rows->total()) }} products that match
          <input type="hidden" name="total" value="{{ $rows->total() }}">
        </label>
      @endif
      <button type="submit" name="bulk_action" value="publish" class="btn btn--sm btn--secondary">Publish</button>
      <button type="submit" name="bulk_action" value="hide" class="btn btn--sm btn--secondary">Hide</button>
      <button type="reset" class="btn btn--sm btn--link">Clear</button>
    </form>
  @endcan
  <div class="table-wrap">
    <table class="table table--orders table--catalog">
      <thead>
        <tr>
          @can('products.edit')<th scope="col" class="col-check"><input type="checkbox" data-check-all form="product-bulk" aria-label="Select every product on this page"></th>@endcan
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
            @can('products.edit')<td class="col-check"><input type="checkbox" class="row-check" name="products[]" value="{{ $row['id'] }}" form="product-bulk" aria-label="Select {{ $row['title'] }}"></td>@endcan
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
