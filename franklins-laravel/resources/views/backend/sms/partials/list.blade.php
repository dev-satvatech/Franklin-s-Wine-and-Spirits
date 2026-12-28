{{-- One page of SMS subscribers. Drawn again when the search or a filter changes and after unsubscribing or resubscribing. $subscribers: SmsSubscriberListing's rows. --}}
@if ($subscribers->isEmpty())
  <div class="empty">
    <strong>No subscribers here</strong>
    <span>Numbers from the home page’s “Get discounts by text” form that match this search and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--sms table--subscribers">
      <thead>
        <tr>
          @can('sms.send')<th scope="col" class="col-check"><input type="checkbox" id="check-all" aria-label="Select all subscribed numbers on this page"></th>@endcan
          <th scope="col">Mobile number</th>
          <th scope="col">Subscribed on</th>
          <th scope="col">Customer</th>
          <th scope="col">Status</th>
          <th scope="col">Unsubscribe by</th>
          <th scope="col">Unsubscribe date &amp; time</th>
          <th scope="col">Submitted by customer</th>
          <th scope="col">Matching customer account</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($subscribers as $subscriber)
          <tr>
            @can('sms.send')<td class="col-check"><input type="checkbox" class="row-check" value="{{ $subscriber['id'] }}" aria-label="Select {{ $subscriber['phone'] }}" @unless ($subscriber['subscribed']) disabled title="Unsubscribed: can’t get messages" @endunless></td>@endcan
            <td data-label="Mobile number"><span class="cell-num">{{ $subscriber['phone'] }}</span></td>
            <td data-label="Subscribed on">
              @if ($subscriber['date'])
                <span class="cell-stack"><span>{{ $subscriber['date'] }}</span><small>{{ $subscriber['time'] }}</small></span>
              @else
                <span class="sms-none">Never</span>
              @endif
            </td>
            <td data-label="Customer">{{ $subscriber['type'] }}</td>
            <td data-label="Status"><span class="pill pill--{{ $subscriber['subscribed'] ? 'success' : 'neutral' }}">{{ $subscriber['status'] }}</span></td>
            <td data-label="Unsubscribe by">
              @if ($subscriber['stopped'])
                <span class="cell-stack cell-stack--start"><span class="pill pill--danger">{{ $subscriber['unsubscribedBy'] }} (STOP)</span><small>Only the customer can sign up again</small></span>
              @elseif ($subscriber['resubscribeUrl'])
                <span class="cell-stack cell-stack--start">
                  <span class="pill pill--neutral">{{ $subscriber['unsubscribedBy'] }}</span>
                  @can('sms.send')<button type="button" class="btn btn--sm btn--link sms-resubscribe" data-resubscribe="{{ $subscriber['resubscribeUrl'] }}" data-phone="{{ $subscriber['phone'] }}" aria-label="Resubscribe {{ $subscriber['phone'] }}">Resubscribe</button>@endcan
                </span>
              @else
                <span class="sms-none">—</span>
              @endif
            </td>
            <td data-label="Unsubscribe date &amp; time">
              @if ($subscriber['unsubscribedDate'])
                <span class="cell-stack"><span>{{ $subscriber['unsubscribedDate'] }}</span><small>{{ $subscriber['unsubscribedTime'] }}</small></span>
              @else
                <span class="sms-none">—</span>
              @endif
            </td>
            <td data-label="Submitted by customer">
              <span class="cell-stack">
                <span>{{ $subscriber['byCustomer'] ? 'Yes' : 'No' }}</span>
                {{-- Signed in, but with a number that is not in the account. --}}
                @if ($subscriber['signedIn'])<small>Signed in as <x-backend.link can="customers.view" :href="$subscriber['signedIn']['url']">{{ $subscriber['signedIn']['name'] }}</x-backend.link></small>@endif
              </span>
            </td>
            <td data-label="Matching customer account" class="col-customer">
              @forelse ($subscriber['accounts'] as $account)
                <span class="cell-stack"><x-backend.link can="customers.view" :href="$account['url']" class="cell-strong">{{ $account['name'] }}</x-backend.link><small>{{ $account['email'] }}</small></span>
              @empty
                <span class="sms-none">—</span>
              @endforelse
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $subscribers, 'noun' => 'subscriber'])
