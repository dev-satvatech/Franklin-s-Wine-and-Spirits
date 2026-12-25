@use('App\Services\Emails\MailSettings')
@use('App\Services\Settings\StoreSettings')
{{-- $settings: MailSettings, $env: the sender in .env, $store: StoreSettings, $testTo --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-emails'], 'js' => ['admin-emails']])

@section('title', 'Email settings')
@section('page_class', 'page--settings')

@php
  $server = $settings->server();
  $own = $errors->any() && old('host') !== null ? (bool) old('own') : $settings->usesOwnServer();
@endphp

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Email settings</h1>
    <p class="page-head__meta">Who emails come from, the mail server that sends them, and who gets those to the store.</p>
  </div>
</div>

@include('backend.emails.partials.tabs')
<div data-email-notice>@include('backend.emails.partials.log-notice')</div>

<div class="email-settings">
  <section class="card" aria-labelledby="sender-title">
    <h2 class="card__title" id="sender-title">Sender</h2>
    <form method="post" action="{{ route('admin.emails.settings.sender') }}" class="settings-form" novalidate data-email-settings data-failed="The sender was not saved">
      @csrf
      @method('PUT')
      <div class="settings-fields">
        <x-backend.field name="from_name" label="Sender name" optional maxlength="100" :value="$settings->fromName()" :placeholder="$env['name']" hint="Empty: the name from the server’s .env file." />
        <x-backend.field name="from_address" label="Sender address" type="email" optional maxlength="255" :value="$settings->fromAddress()" :placeholder="$env['address']" hint="Most mail servers only accept their own mailbox here." />
        <x-backend.field name="reply_to" label="Reply address" type="email" optional wide maxlength="255" :value="$settings->replyAddress()" hint="Gets the answers when customers reply. Empty: the sender address. Emails about inquiries and claims keep the address that handles them." />
      </div>
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary" aria-label="Save sender" data-busy="Saving…">Save changes</button></div>
    </form>
  </section>

  <section class="card" aria-labelledby="server-title">
    <div class="sms-provider__head">
      <h2 class="card__title" id="server-title">Mail server (SMTP)</h2>
      <span data-server-pill class="pill pill--dot {{ $settings->sendsForReal() ? 'pill--success' : 'pill--neutral' }}">{{ $settings->sendsForReal() ? 'Set up' : 'Not set up' }}</span>
    </div>
    <form method="post" action="{{ route('admin.emails.settings.server') }}" class="settings-form" novalidate autocomplete="off" data-email-settings data-failed="The mail server was not saved" data-server-form>
      @csrf
      @method('PUT')
      <div class="edit-field sms-provider__choice">
        <label for="own">Use</label>
        <select id="own" name="own" autocomplete="off">
          <option value="0" @selected(! $own)>The mail server in the .env file</option>
          <option value="1" @selected($own)>The mail server entered here</option>
        </select>
      </div>
      <fieldset class="settings-fields sms-provider__fields" data-server-fields @if (! $own) hidden disabled @endif>
        <legend class="sr-only">Mail server details</legend>
        <x-backend.field name="host" label="Host" maxlength="255" spellcheck="false" :value="$server['host']" hint="Your email provider has these details, for example smtp.example.com." />
        <x-backend.field name="port" label="Port" type="number" inputmode="numeric" min="1" max="65535" :value="$server['port']" />
        <x-backend.field name="encryption" label="Security" :options="MailSettings::ENCRYPTIONS" :value="$server['encryption']" />
        <x-backend.field name="username" label="Username" optional maxlength="255" spellcheck="false" :value="$server['username']" hint="Often the whole email address." />
        <div class="edit-field edit-field--wide">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" maxlength="255" autocomplete="new-password" aria-describedby="password-hint password-error" @if ($server['password'] !== '') placeholder="Saved. Leave empty to keep it" @endif @error('password') aria-invalid="true" @enderror>
          <span class="settings-hint" id="password-hint">Saved encrypted and never shown again. Some providers want an app password here.</span>
          <span class="edit-field__error" id="password-error" data-error="password">@error('password'){{ $message }}@enderror</span>
        </div>
      </fieldset>
      <p class="settings-text" data-server-env @if ($own) hidden @endif>A developer sets this one up on the server.<span data-server-kept @if ($server['host'] === '') hidden @endif> The details you entered here stay saved.</span></p>
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary" aria-label="Save mail server" data-busy="Checking…">Check and save</button></div>
    </form>
  </section>

  <section class="card" aria-labelledby="test-title">
    <div>
      <h2 class="card__title" id="test-title">Send a test email</h2>
      <p class="card__sub">A short message with the settings that are saved.</p>
    </div>
    <form method="post" action="{{ route('admin.emails.settings.test') }}" class="settings-form" novalidate data-email-settings data-failed="The test was not sent">
      @csrf
      <x-backend.field name="to" id="test-to" label="Send to" type="email" maxlength="255" :value="$testTo" />
      <div class="settings-form__actions"><button type="submit" class="btn btn--secondary" data-busy="Sending…">Send test email</button></div>
    </form>
  </section>

  <section class="card" aria-labelledby="store-title">
    <h2 class="card__title" id="store-title">Emails to the store</h2>
    <form method="post" action="{{ route('admin.emails.settings.store') }}" class="settings-form" novalidate data-email-settings data-failed="The addresses were not saved">
      @csrf
      @method('PUT')
      @php([$orders, $events] = [StoreSettings::FIELDS[StoreSettings::ORDER_EMAIL], StoreSettings::FIELDS[StoreSettings::EVENTS_EMAIL]])
      <div class="settings-fields">
        <x-backend.field name="order_email" :label="$orders['label']" type="email" optional maxlength="255" :value="$store->orderEmail()" :hint="$orders['hint']" />
        <x-backend.field name="events_email" :label="$events['label']" type="email" optional maxlength="255" :value="$store->ownEventsEmail()" :placeholder="$store->storeEmail()" :hint="$events['hint']" />
      </div>
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary" aria-label="Save emails to the store" data-busy="Saving…">Save changes</button></div>
    </form>
  </section>
</div>
@endsection
