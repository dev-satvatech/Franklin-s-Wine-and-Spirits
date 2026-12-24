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
            <td data-label="Products"><a class="cell-link" href="{{ $row['productsUrl'] }}">{{ $row['products'] }}<span class="sr-only"> products with {{ $row['title'] }}</span></a></td>
            <td data-label="Status">
              <form method="post" action="{{ route('admin.tags.status', $row['id']) }}" data-row-status data-failed="The tag was not changed">
                @csrf
                <button type="submit" class="switch switch--row" role="switch" name="status" value="{{ $row['active'] ? 0 : 1 }}" aria-checked="{{ $row['active'] ? 'true' : 'false' }}" aria-label="Active: {{ $row['title'] }}">
                  <span>{{ $row['status'] }}</span>
                  <span class="switch__track" aria-hidden="true"></span>
                </button>
              </form>
            </td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">Edit<span class="sr-only"> {{ $row['title'] }}</span></a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'tag'])
