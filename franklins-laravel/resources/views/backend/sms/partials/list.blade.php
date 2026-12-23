{{-- One page of SMS subscribers. Drawn again when the search or a filter changes and after unsubscribing. $subscribers: SmsSubscriberListing's rows. --}}
@if ($subscribers->isEmpty())
  <div class="empty">
    <strong>No subscribers here</strong>
    <span>Numbers from the home page’s “Get discounts by text” form that match this search and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--sms">
      <thead>
        <tr>
          <th scope="col" class="col-check"><input type="checkbox" id="check-all" aria-label="Select all subscribed numbers on this page"></th>
          <th scope="col">Mobile number</th>
          <th scope="col">Subscribed on</th>
          <th scope="col">Customer</th>
          <th scope="col">Status</th>
          <th scope="col">SMS consent</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($subscribers as $subscriber)
          <tr>
            <td class="col-check"><input type="checkbox" class="row-check" value="{{ $subscriber['id'] }}" aria-label="Select {{ $subscriber['phone'] }}" @unless ($subscriber['subscribed']) disabled title="Unsubscribed: can’t get messages" @endunless></td>
            <td data-label="Mobile number"><span class="cell-num">{{ $subscriber['phone'] }}</span></td>
            <td data-label="Subscribed on"><span class="cell-stack"><span>{{ $subscriber['date'] }}</span><small>{{ $subscriber['time'] }}</small></span></td>
            <td data-label="Customer" class="col-customer">
              <span class="cell-stack">
                @if ($subscriber['url'])
                  <a class="cell-strong" href="{{ $subscriber['url'] }}">{{ $subscriber['name'] }}</a>
                @else
                  <span @class(['cell-strong' => $subscriber['name']])>{{ $subscriber['name'] ?? 'Guest' }}</span>
                @endif
                @if ($subscriber['email'])<small>{{ $subscriber['email'] }}</small>@endif
              </span>
            </td>
            <td data-label="Status">
              <span class="cell-stack cell-stack--start">
                <span class="pill pill--dot pill--{{ $subscriber['subscribed'] ? 'success' : 'neutral' }}">{{ $subscriber['status'] }}</span>
                @if ($subscriber['unsubscribed'])<small>{{ $subscriber['unsubscribed'] }}</small>@endif
              </span>
            </td>
            <td data-label="SMS consent" class="col-consent">
              <span class="cell-stack"><span>{{ $subscriber['consent'] }}</span><small>{{ $subscriber['ip'] }} · {{ $subscriber['browser'] }}</small></span>
              <details>
                <summary>Details</summary>
                <span>Agreed to: “{{ $subscriber['consentText'] }}”</span>
                @if ($subscriber['userAgent'])<span>Browser: {{ $subscriber['userAgent'] }}</span>@endif
              </details>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $subscribers, 'noun' => 'subscriber'])
