{{-- The brands. Drawn again when the search or a filter changes. $rows: BrandListing's rows. --}}
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'brands'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog">
      <thead>
        <tr>
          <th scope="col">ID</th>
          <th scope="col">Brand</th>
          <th scope="col">Products</th>
          <th scope="col">Status</th>
          <th scope="col">Added</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td data-label="ID">{{ $row['id'] }}</td>
            <td class="col-wide">
              <span class="product-cell">
                @if ($row['logo'])<img src="{{ $row['logo'] }}" alt="" width="40" height="48" loading="lazy">@else<span class="product-cell__none" aria-hidden="true">{{ Str::upper(mb_substr($row['title'], 0, 1)) }}</span>@endif
                <span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a><small>{{ $row['slug'] }}</small></span>
              </span>
            </td>
            <td data-label="Products">{{ $row['products'] }}</td>
            <td data-label="Status"><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></td>
            <td data-label="Added" class="col-date">{{ $row['added'] }}</td>
            <td class="col-action">
              <div class="row-actions">
                <a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">@can('brands.edit') Edit @else View @endcan<span class="sr-only"> {{ $row['title'] }}</span></a>
                @include('backend.catalog.partials.row-delete', ['can' => 'brands.delete', 'url' => $row['deleteUrl'], 'name' => $row['title'], 'blocked' => $row['products'] > 0 ? 'It has products, so it can’t be deleted. You can set it to Inactive.' : null])
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'brand'])
