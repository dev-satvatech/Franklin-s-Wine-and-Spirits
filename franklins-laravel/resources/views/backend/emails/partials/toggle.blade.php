{{-- The on/off switch of one email, sent by admin-emails.js; a button without JavaScript. $template, $enabled --}}
@if ($template->canBeDisabled())
  <form method="post" action="{{ route('admin.emails.enable', $template) }}" class="email-toggle" data-email-toggle @if ($warning = $template->disableWarning()) data-warning="{{ $warning }}" @endif data-label="{{ $template->label() }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
    <button type="submit" class="switch" role="switch" aria-checked="{{ $enabled ? 'true' : 'false' }}" aria-label="Send “{{ $template->label() }}”">
      <span data-toggle-text>{{ $enabled ? 'On' : 'Off' }}</span>
      <span class="switch__track" aria-hidden="true"></span>
    </button>
  </form>
@else
  <span class="email-always">Always on</span>
@endif
