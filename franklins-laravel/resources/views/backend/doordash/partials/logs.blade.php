{{-- One page of the log. $rows: DoorDashListing::log() --}}
@if ($rows->isEmpty())
  <div class="empty">
    <strong>No log lines here</strong>
    <span>{{ $filters->environment->label() }} log lines that match this search and these filters will show up here.</span>
  </div>
@else
  @include('backend.doordash.partials.log-table')
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'line'])
