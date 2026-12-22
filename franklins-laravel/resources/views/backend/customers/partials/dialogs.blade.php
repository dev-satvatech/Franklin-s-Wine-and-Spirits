{{-- The boxes behind the Account card's buttons. $user, $name --}}
<dialog class="dialog" id="password-dialog" aria-labelledby="password-title">
  <form method="post" action="{{ route('admin.customers.password', $user) }}" class="dialog__form" data-customer-action>
    @csrf
    @method('PUT')
    <h2 class="card__title" id="password-title">Set a new password</h2>
    <p>{{ $name }} will be signed out on every device and needs the new password to sign in.</p>
    @foreach ([
        ['new_password', 'New password', 'new-password', 'At least 8 characters, and not a common password.'],
        ['new_password_confirmation', 'New password again', 'new-password', null],
        ['your_password', 'Your own password', 'current-password', 'To confirm that it’s you.'],
    ] as [$field, $label, $autocomplete, $hint])
      <div class="dialog__field">
        <label for="{{ $field }}">{{ $label }}</label>
        <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}" maxlength="255" required aria-describedby="{{ $field }}-help">
        <span id="{{ $field }}-help">
          @if ($hint)<span class="info__muted">{{ $hint }}</span>@endif
          <span class="dialog__error" data-error="{{ $field }}"></span>
        </span>
      </div>
    @endforeach
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--primary">Save password</button>
    </div>
  </form>
</dialog>

<dialog class="dialog" id="reset-link-dialog" aria-labelledby="reset-link-title">
  <form method="post" action="{{ route('admin.customers.reset-link', $user) }}" class="dialog__form" data-reset-link>
    @csrf
    <h2 class="card__title" id="reset-link-title">Password reset link</h2>
    <p>Anyone with this link can set the password, so give it only to {{ $name }}. It works once, for {{ config('auth.passwords.users.expire') }} minutes, and cancels any earlier link.</p>
    <div class="dialog__field" data-link-box hidden>
      <label for="reset-link">Link</label>
      <input id="reset-link" type="text" readonly>
    </div>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Close</button>
      <button type="submit" class="btn btn--primary" data-link-create>Create link</button>
      <button type="button" class="btn btn--primary" data-link-copy hidden>Copy link</button>
    </div>
  </form>
</dialog>

<dialog class="dialog" id="block-dialog" aria-labelledby="block-title">
  <form method="post" action="{{ route('admin.customers.block', $user) }}" class="dialog__form" data-customer-action>
    @csrf
    <h2 class="card__title" id="block-title">Block {{ $name }}?</h2>
    <p>They will be signed out on every device and can’t sign in until you unblock them. Their orders stay as they are, and they can still order as a guest.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Block customer</button>
    </div>
  </form>
</dialog>
