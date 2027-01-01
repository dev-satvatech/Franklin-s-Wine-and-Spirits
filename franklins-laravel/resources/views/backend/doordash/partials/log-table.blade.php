{{-- $rows: DoorDashListing::log(). Credentials and tokens were taken out before the line was saved (DoorDashLogger). --}}
<div class="table-wrap">
  <table class="table table--orders table--doordash table--doordash-log">
    <thead>
      <tr>
        <th scope="col">Date and time</th>
        <th scope="col">Action</th>
        <th scope="col">Result</th>
        <th scope="col">Order and delivery</th>
        <th scope="col">What happened</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($rows as $row)
        <tr>
          <td data-label="Date and time"><span class="cell-stack"><span>{{ $row['date'] }}</span><small>{{ $row['time'] }}</small></span></td>
          <td data-label="Action"><span class="cell-stack"><span>{{ $row['action'] }}</span>@if ($row['by'])<small>{{ $row['by'] }}</small>@endif</span></td>
          <td data-label="Result">
            <span class="cell-stack cell-stack--start">
              <span class="pill pill--dot pill--{{ $row['status']->pill() }}">{{ $row['status']->label() }}</span>
              @if ($row['http'])<small>HTTP {{ $row['http'] }}{{ $row['duration'] ? ' · '.$row['duration'] : '' }}</small>@endif
            </span>
          </td>
          <td data-label="Order and delivery" class="col-id">
            <span class="cell-stack">
              @if ($row['orderUrl'])<a class="cell-strong" href="{{ $row['orderUrl'] }}">#{{ $row['order'] }}</a>@elseif ($row['order'])<span class="cell-strong">#{{ $row['order'] }}</span>@else<span>—</span>@endif
              @if ($row['delivery'])<small>{{ $row['delivery'] }}</small>@endif
            </span>
          </td>
          <td data-label="What happened" class="col-log">
            <span @class(['is-failed' => $row['status'] === \App\Enums\DoorDashLogStatus::Failed])>{{ $row['message'] }}</span>
            @if ($row['code'] || $row['error'] || $row['request'] || $row['response'])
              <details>
                <summary>Details<span class="sr-only"> of {{ $row['action'] }}, {{ $row['time'] }}</span></summary>
                <dl>
                  @if ($row['code'])<dt>Error code</dt><dd><code>{{ $row['code'] }}</code></dd>@endif
                  @if ($row['error'])<dt>Error message</dt><dd>{{ $row['error'] }}</dd>@endif
                  @if ($row['request'])<dt>{{ $row['action'] === 'Webhook' ? 'Payload' : 'Request' }}</dt><dd><pre tabindex="0">{{ $row['request'] }}</pre></dd>@endif
                  @if ($row['response'])<dt>Response</dt><dd><pre tabindex="0">{{ $row['response'] }}</pre></dd>@endif
                </dl>
              </details>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
