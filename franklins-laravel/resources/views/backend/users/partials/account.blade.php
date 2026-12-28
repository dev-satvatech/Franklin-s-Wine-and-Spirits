{{-- $a: CustomerProfile::accountCard(). Drawn again when the details are saved. --}}
<div><dt>Status</dt><dd><span class="pill pill--{{ $a['blockedSince'] ? 'danger' : 'success' }}">{{ $a['blockedSince'] ? 'Blocked' : 'Active' }}</span></dd></div>
@if ($a['blockedSince'])
  <div><dt>Blocked on</dt><dd>{{ $a['blockedSince'] }}</dd></div>
  @if ($a['blockedNote'])
    <div class="blocked-note"><dt>Note</dt><dd>{{ $a['blockedNote'] }}</dd></div>
  @endif
@endif
<div><dt>Email address</dt><dd><span class="pill pill--{{ $a['verifiedOn'] ? 'success' : 'neutral' }}">{{ $a['verifiedOn'] ? 'Confirmed' : 'Not confirmed' }}</span></dd></div>
@if ($a['verifiedOn'])
  <div><dt>Confirmed on</dt><dd>{{ $a['verifiedOn'] }}</dd></div>
@endif
<div><dt>Registered</dt><dd>{{ $a['registered'] }}</dd></div>
