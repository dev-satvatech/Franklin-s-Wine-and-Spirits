{{-- What the coupon applies to. $scope: CouponDetails::scope() --}}
<h3 class="scope-title">Only on</h3>
@if ($scope['only'] === [])
  <p class="settings-text">Every product{{ $scope['except'] === [] ? '' : ', except the ones below' }}.</p>
@endif
@foreach (['only', 'except'] as $list)
  @if ($scope[$list] !== [])
    @if ($list === 'except')<h3 class="scope-title">Not on</h3>@endif
    <ul class="plain-list">
      @foreach ($scope[$list] as $entry)
        <li>@if ($entry['url'])<a href="{{ $entry['url'] }}">{{ $entry['text'] }}</a>@else{{ $entry['text'] }}@endif</li>
      @endforeach
    </ul>
  @endif
@endforeach
