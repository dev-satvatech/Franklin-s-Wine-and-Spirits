@use('App\Enums\DoorDashEnvironment')
@use('App\Services\DoorDash\DoorDashSettings')
{{-- DoorDash Drive: on or off, Sandbox or Production, and the credentials of both. $doordash: DoorDashSettings. Drawn again after saving. A saved signing secret is never put in the page. --}}
@php
  $current = $doordash->environment();
  $selected = DoorDashEnvironment::tryFrom((string) old('environment', $current->value)) ?? $current;
@endphp
<div class="sms-provider__head">
  <h2 class="card__title" id="doordash-title" tabindex="-1">DoorDash</h2>
  @if ($doordash->isReady())
    <span class="pill pill--dot pill--{{ $current === DoorDashEnvironment::Production ? 'success' : 'warning' }}">On, {{ $current->label() }}</span>
  @else
    <span class="pill pill--dot pill--neutral">{{ $doordash->enabled() ? 'Credentials missing' : 'Off' }}</span>
  @endif
</div>
<p class="settings-text">Books DoorDash drivers from the order page with DoorDash Drive. Create the credentials and the webhooks in the <a href="https://developer.doordash.com/portal" target="_blank" rel="noopener">DoorDash developer portal</a>.</p>
@error('doordash')<p class="edit-field__error" role="alert">{{ $message }}</p>@enderror

<form method="post" action="{{ route('admin.settings.doordash.update') }}" class="settings-form" novalidate autocomplete="off" data-panel-form data-doordash-form data-failed="DoorDash was not saved">
  @csrf
  @method('PUT')
  <div class="settings-fields">
    <x-backend.status-switch name="enabled" id="doordash-enabled" label="DoorDash booking" :value="$doordash->enabled() ? '1' : '0'" yes="Enabled" no="Disabled" hint="Off stops new rates and bookings. Drivers who are already booked are still followed." />
    <fieldset class="edit-field doordash-env">
      <legend>Environment for new bookings</legend>
      <div class="doordash-env__choices">
        @foreach (DoorDashEnvironment::cases() as $environment)
          <label class="doordash-env__choice">
            <input type="radio" name="environment" value="{{ $environment->value }}" @checked($environment === $selected)>
            <span><strong>{{ $environment->label() }}</strong><small>{{ $environment === DoorDashEnvironment::Sandbox ? 'For tests. No driver comes.' : 'Real drivers and real costs.' }}</small></span>
          </label>
        @endforeach
      </div>
      <span class="edit-field__error" data-error="environment">{{ $errors->first('environment') }}</span>
    </fieldset>
  </div>

  @if ($current !== DoorDashEnvironment::Production)
    <div class="edit-field" data-confirm-production @if ($selected !== DoorDashEnvironment::Production) hidden @endif>
      <label class="email-check"><input type="checkbox" name="confirm_production" value="1"> Yes, use Production. Every booking sends a real driver, and DoorDash charges the store.</label>
      <span class="edit-field__error" data-error="confirm_production">{{ $errors->first('confirm_production') }}</span>
    </div>
  @endif

  @foreach (DoorDashEnvironment::cases() as $environment)
    @php
      $values = $doordash->credentials($environment);
    @endphp
    <fieldset class="doordash-credentials">
      <legend>{{ $environment->label() }} credentials</legend>
      <div class="settings-fields">
        @foreach (DoorDashSettings::FIELDS as $field => $label)
          @php
            $id = "doordash-{$environment->value}-{$field}";
            $name = "credentials.{$environment->value}.{$field}";
            $secret = $field === 'signing_secret';
          @endphp
          <div class="edit-field">
            <label for="{{ $id }}">{{ $label }} <code>{{ $field }}</code></label>
            <input id="{{ $id }}" name="credentials[{{ $environment->value }}][{{ $field }}]" type="{{ $secret ? 'password' : 'text' }}" maxlength="200" spellcheck="false"
              autocomplete="{{ $secret ? 'new-password' : 'off' }}" aria-describedby="{{ $id }}-error" value="{{ $secret ? '' : $values[$field] }}"
              @if ($secret && $values[$field] !== '') placeholder="Saved. Leave empty to keep it" @endif
              @error($name) aria-invalid="true" @enderror>
            <span class="edit-field__error" id="{{ $id }}-error" data-error="{{ $name }}">{{ $errors->first($name) }}</span>
          </div>
        @endforeach
      </div>
    </fieldset>
  @endforeach

  <div class="settings-form__actions">
    <button type="submit" class="btn btn--primary" aria-label="Save DoorDash">Save changes</button>
  </div>
</form>

@foreach (DoorDashEnvironment::cases() as $environment)
  @continue($doordash->webhookSecret($environment) === '')
  <section class="doordash-connection" aria-labelledby="doordash-{{ $environment->value }}-connection">
    <div class="sms-provider__head">
      <h3 class="doordash-connection__title" id="doordash-{{ $environment->value }}-connection">{{ $environment->label() }} connection</h3>
      <div class="doordash-connection__buttons">
        @if ($doordash->hasCredentials($environment))
          <form method="post" action="{{ route('admin.settings.doordash.test', $environment) }}" data-panel-form data-failed="The {{ $environment->label() }} connection doesn’t work">
            @csrf
            <button type="submit" class="btn btn--sm btn--secondary" data-busy="Testing…" aria-label="Test the {{ $environment->label() }} connection">Test connection</button>
          </form>
        @endif
        <form method="post" action="{{ route('admin.settings.doordash.webhook-secret', $environment) }}" data-panel-form data-failed="There is no new secret">
          @csrf
          <button type="submit" class="btn btn--sm btn--secondary" aria-label="New {{ $environment->label() }} webhook secret" title="The old secret stops working at once">New webhook secret</button>
        </form>
      </div>
    </div>
    <div class="settings-fields">
      <div class="edit-field">
        <label for="doordash-{{ $environment->value }}-webhook">Webhook address</label>
        <div class="settings-row">
          <input id="doordash-{{ $environment->value }}-webhook" type="text" readonly value="{{ $doordash->webhookUrl($environment) }}">
          <button type="button" class="btn btn--secondary" data-copy="doordash-{{ $environment->value }}-webhook"><span data-copy-label aria-live="polite">Copy</span><span class="sr-only"> {{ $environment->label() }} webhook address</span></button>
        </div>
      </div>
      <div class="edit-field">
        <label for="doordash-{{ $environment->value }}-secret">Webhook secret</label>
        {{-- Longer than the field: selecting it with the mouse can miss the end. --}}
        <div class="settings-row">
          <input id="doordash-{{ $environment->value }}-secret" type="text" readonly value="{{ $doordash->webhookSecret($environment) }}" autocomplete="off">
          <button type="button" class="btn btn--secondary" data-copy="doordash-{{ $environment->value }}-secret"><span data-copy-label aria-live="polite">Copy</span><span class="sr-only"> {{ $environment->label() }} webhook secret</span></button>
        </div>
      </div>
    </div>
    <span class="settings-hint">In the DoorDash portal, open Webhooks for {{ $environment->label() }}, paste the address, choose Basic Auth and paste the secret as the Authorization header.
      @unless ($doordash->isPublic()) <strong>This works only on the live website: its https address must be set as APP_URL on the server.</strong>@endunless
    </span>
  </section>
@endforeach
