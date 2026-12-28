{{-- The events as a list. Drawn again when the search or a filter changes. $rows: EventListing's rows. --}}
@include('backend.events.partials.tabs', ['tab' => 'list'])
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'events'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog table--events">
      <thead>
        <tr>
          <th scope="col">Date</th>
          <th scope="col">Event</th>
          <th scope="col">Type</th>
          <th scope="col">Price</th>
          <th scope="col">Guests</th>
          <th scope="col">Status</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td data-label="Date" class="col-date"><span class="cell-stack"><span>{{ $row['date'] }}</span><small>{{ $row['time'] }}</small></span></td>
            <td class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ $row['url'] }}">{{ $row['title'] }}</a>@if ($row['summary'])<small>{{ Str::limit($row['summary'], 90) }}</small>@endif</span></td>
            <td data-label="Type">{{ $row['type'] }}</td>
            <td data-label="Price">{{ $row['price'] }}</td>
            <td data-label="Guests"><span class="cell-stack"><span>{{ $row['places'] ?? '—' }}</span><small>{{ $row['full'] ? 'Fully booked' : ($row['rsvp'] ? 'Booking on' : 'Booking off') }}</small></span></td>
            <td data-label="Status"><span class="cell-stack"><span><span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span></span>@if ($row['over'])<small>Over</small>@endif</span></td>
            <td class="col-action">
              <div class="row-actions">
                <a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">@can('events.edit') Edit @else View @endcan<span class="sr-only"> {{ $row['title'] }}</span></a>
                @can('events.create')<a class="btn btn--sm btn--secondary" href="{{ $row['copyUrl'] }}">Duplicate<span class="sr-only"> {{ $row['title'] }}</span></a>@endcan
                @include('backend.catalog.partials.row-delete', ['can' => 'events.delete', 'url' => $row['deleteUrl'], 'name' => $row['title'], 'blocked' => $row['blocked']])
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'event'])
