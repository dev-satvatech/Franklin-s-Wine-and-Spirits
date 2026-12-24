@use('App\Services\Sms\SmsReporter')
{{-- Who sends the text messages, and the account's details. $sms: SmsSettings. Drawn again after saving. A saved secret is never put in the page. --}}
@php
  $chosen = $sms->chosen();
  $selected = old('provider', $chosen);
@endphp
<div class="sms-provider__head">
  <h2 class="card__title" id="sms-title" tabindex="-1">SMS provider</h2>
  @if ($chosen !== '' && app(\App\Services\Sms\SmsGateway::class)->provider())
    <span class="pill pill--dot pill--success">{{ $sms->label($chosen) }} is set up</span>
  @else
    <span class="pill pill--dot pill--neutral">Not set up</span>
  @endif
</div>
<p class="settings-text">Sends the texts you write on the <a href="{{ route('admin.sms.index') }}">SMS notifications</a> page.</p>
@include('backend.sms.partials.balance')

<form method="post" action="{{ route('admin.settings.sms.update') }}" class="settings-form" novalidate autocomplete="off" data-panel-form data-sms-provider-form data-failed="The SMS provider was not saved">
  @csrf
  @method('PUT')
  <div class="edit-field sms-provider__choice">
    <label for="sms-provider">Provider</label>
    <select id="sms-provider" name="provider" autocomplete="off" aria-describedby="sms-provider-error" @error('provider') aria-invalid="true" @enderror>
      <option value="">None, texts can’t be sent</option>
      @foreach ($sms->providers() as $name => $provider)
        <option value="{{ $name }}" @selected($name === $selected)>{{ $provider::label() }}</option>
      @endforeach
    </select>
    <span class="edit-field__error" id="sms-provider-error" data-error="provider">@error('provider'){{ $message }}@enderror</span>
  </div>

  @foreach ($sms->providers() as $name => $provider)
    @php($values = $sms->values($name))
    {{-- admin-settings.js shows only the chosen provider's fields. --}}
    <fieldset class="settings-fields sms-provider__fields" data-sms-provider="{{ $name }}" @if ($name !== $selected) hidden disabled @endif>
      <legend class="sr-only">{{ $provider::label() }} details</legend>
      @foreach ($provider::fields() as $field)
        @php($id = "sms-{$name}-{$field->name}")
        <div class="edit-field">
          <label for="{{ $id }}">{{ $field->label }}</label>
          <input id="{{ $id }}" name="sms_details[{{ $name }}][{{ $field->name }}]" type="{{ $field->secret ? 'password' : 'text' }}" maxlength="200" spellcheck="false"
            autocomplete="{{ $field->secret ? 'new-password' : 'off' }}" aria-describedby="{{ $id }}-help" value="{{ $field->secret ? '' : $values[$field->name] }}"
            @if ($field->secret && $values[$field->name] !== '') placeholder="Saved. Leave empty to keep it" @endif
            @error("sms_details.{$name}.{$field->name}") aria-invalid="true" @enderror>
          <span id="{{ $id }}-help">
            <span class="settings-hint">{{ $field->hint }}</span>
            <span class="edit-field__error" data-error="sms_details.{{ $name }}.{{ $field->name }}">{{ $errors->first("sms_details.{$name}.{$field->name}") }}</span>
          </span>
        </div>
      @endforeach
      @if (is_subclass_of($provider, SmsReporter::class))
        <div class="edit-field edit-field--wide">
          <label for="sms-{{ $name }}-webhook">Address for replies</label>
          <input id="sms-{{ $name }}-webhook" type="text" readonly value="{{ $sms->webhookUrl($name) }}" aria-describedby="sms-{{ $name }}-webhook-help">
          <span class="settings-hint" id="sms-{{ $name }}-webhook-help">{{ $provider::webhookHint() }}
            @unless ($sms->isPublic()) <strong>This works only on the live website: its https address must be set as APP_URL on the server.</strong>@endunless
          </span>
        </div>
      @endif
    </fieldset>
  @endforeach

  <div class="settings-form__actions">
    <button type="submit" class="btn btn--primary" aria-label="Save SMS provider">Save changes</button>
  </div>
</form>
