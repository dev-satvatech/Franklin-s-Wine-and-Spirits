{{-- One page of login logs. Drawn again when the search or a filter changes and after deleting. $logs: LoginLogListing's rows. --}}
@if ($logs->isEmpty())
  <div class="empty">
    <strong>No logins here</strong>
    <span>Logins that match this search and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--logins">
      <thead>
        <tr>
          @can('storeback.delete-login-logs')<th scope="col" class="col-check"><input type="checkbox" id="check-all" aria-label="Select all logs on this page"></th>@endcan
          <th scope="col">Date and time</th>
          <th scope="col">User</th>
          <th scope="col">Status</th>
          <th scope="col">Portal</th>
          <th scope="col">IP address</th>
          <th scope="col">Browser and device</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($logs as $log)
          <tr>
            @can('storeback.delete-login-logs')<td class="col-check"><input type="checkbox" class="row-check" value="{{ $log['id'] }}" aria-label="Select the login of {{ $log['email'] }}, {{ $log['date'] }} {{ $log['time'] }}"></td>@endcan
            <td data-label="Date and time"><span class="cell-stack"><span>{{ $log['date'] }}</span><small>{{ $log['time'] }}</small></span></td>
            <td data-label="User" class="col-user">
              <span class="cell-stack">
                @if ($log['url'])
                  <a class="cell-strong" href="{{ $log['url'] }}">{{ $log['name'] }}</a>
                @else
                  <span class="cell-strong">{{ $log['name'] ?? 'No account' }}</span>
                @endif
                <small>{{ $log['email'] }}@if ($log['userId']) · ID {{ $log['userId'] }}@endif</small>
              </span>
            </td>
            <td data-label="Status">
              <span class="cell-stack cell-stack--start">
                <span class="pill pill--dot pill--{{ $log['successful'] ? 'success' : 'danger' }}">{{ $log['successful'] ? 'Successful' : 'Failed' }}</span>
                @if ($log['failure'])<small>{{ $log['failure'] }}</small>@endif
              </span>
            </td>
            <td data-label="Portal"><span class="cell-stack"><span>{{ $log['portal'] }}</span><small>{{ $log['method'] }}</small></span></td>
            <td data-label="IP address" class="col-ip">{{ $log['ip'] }}</td>
            <td data-label="Browser and device" class="col-browser">
              <span class="cell-stack"><span>{{ $log['browser'] }}</span><small>{{ $log['device'] }}</small></span>
              @if ($log['userAgent'])
                <details><summary>Details</summary><span>{{ $log['userAgent'] }}</span></details>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $logs, 'noun' => 'login'])
