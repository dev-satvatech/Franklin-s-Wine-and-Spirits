{{-- The tags. Drawn again when the search or a filter changes. $rows: TagListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'tags'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog">
      <thead>
        <tr>
          <th scope="col">Tag</th>
          <th scope="col">Label</th>
          <th scope="col">Products</th>
          <th scope="col">Status</th>
          <th scope="col">Added</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a><small>{{ $row['slug'] }}</small></span></td>
            <td data-label="Label"><x-backend.tag-pill :tag="$row['tag']" /></td>
            <td data-label="Products"><x-backend.link can="products.view" :href="$row['productsUrl']" class="cell-link">{{ $row['products'] }}<span class="sr-only"> products with {{ $row['title'] }}</span></x-backend.link></td>
            <td data-label="Status"><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">@can('tags.edit') Edit @else View @endcan<span class="sr-only"> {{ $row['title'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'tag'])
