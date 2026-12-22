{{-- Account status and its buttons. $a: CustomerProfile::accountCard(). Drawn again after each button. --}}
@php($user = $a['user'])
<h2 class="card__title" id="account-title" tabindex="-1">Account</h2>
<dl class="kv kv--rows">
  <div><dt>Status</dt><dd><span class="pill pill--dot pill--{{ $a['blockedSince'] ? 'danger' : 'success' }}">{{ $a['blockedSince'] ? 'Blocked' : 'Active' }}</span></dd></div>
  @if ($a['blockedSince'])
    <div><dt>Blocked on</dt><dd>{{ $a['blockedSince'] }}</dd></div>
  @endif
  <div><dt>Email address</dt><dd><span class="pill pill--{{ $a['verifiedOn'] ? 'success' : 'neutral' }}">{{ $a['verifiedOn'] ? 'Verified' : 'Not verified' }}</span></dd></div>
  @if ($a['verifiedOn'])
    <div><dt>Verified on</dt><dd>{{ $a['verifiedOn'] }}</dd></div>
  @endif
  <div><dt>Registered</dt><dd>{{ $a['registered'] }}</dd></div>
  <div><dt>Promotions by email</dt><dd>{{ $a['promotions'] ? 'Yes' : 'No' }}</dd></div>
</dl>

@can('manage-customer', $user)
  @unless ($a['verifiedOn'])
    <form method="post" action="{{ route('admin.customers.verification-email', $user) }}" data-customer-action>
      @csrf
      <button type="submit" class="btn btn--secondary btn--block">Send verification email</button>
    </form>
  @endunless

  <div class="account-actions" role="group" aria-label="Password">
    <span class="info__label">Password</span>
    <form method="post" action="{{ route('admin.customers.reset-email', $user) }}" data-customer-action>
      @csrf
      <button type="submit" class="btn btn--secondary btn--block">Email a reset link</button>
    </form>
    <button type="button" class="btn btn--secondary btn--block" data-dialog-open="reset-link-dialog">Create a reset link to copy</button>
    <button type="button" class="btn btn--secondary btn--block" data-dialog-open="password-dialog">Set a new password</button>
  </div>

  @if ($a['blockedSince'])
    <form method="post" action="{{ route('admin.customers.unblock', $user) }}" data-customer-action>
      @csrf
      <button type="submit" class="btn btn--secondary btn--block">Unblock customer</button>
    </form>
  @else
    <button type="button" class="btn btn--danger-outline btn--block" data-dialog-open="block-dialog">Block customer</button>
  @endif
@endcan
