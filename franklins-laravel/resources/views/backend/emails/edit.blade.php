@use('App\Services\Emails\EmailTemplates')
{{-- One email. $template, $enabled, $changed, $when, $by, $words: EmailWords, $preview: RenderedEmail, $settings: MailSettings, $testTo --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'quill/quill.snow.css', 'admin-catalog', 'admin-emails'], 'js' => ['quill/quill.js', 'admin-editor', 'admin-settings', 'admin-emails']])

@section('title', $template->label().' email')
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.emails.index'), 'label' => 'Back to emails'])
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $template->label() }}</h1>
    <p class="page-head__meta">To: {{ Str::lower($template->recipient()) }}. {{ $template->description() }}.</p>
  </div>
  <div class="page-head__actions email-head">
    <span class="pill pill--dot {{ $changed ? 'pill--success' : 'pill--neutral' }}">{{ $changed ? 'Changed words' : 'Default words' }}</span>
    @include('backend.emails.partials.toggle')
  </div>
</div>
@include('backend.emails.partials.log-notice')

<div class="email-edit">
  <div class="stack">
    <section class="card" aria-labelledby="words-title">
      <h2 class="card__title" id="words-title">Words</h2>
      <form method="post" action="{{ route('admin.emails.update', $template) }}" class="settings-form" id="email-form" novalidate data-email-form data-preview="{{ route('admin.emails.preview', $template) }}">
        @csrf
        @method('PUT')
        <x-backend.field name="subject" label="Subject" required maxlength="200" :value="$words->subject" />
        <x-backend.field name="title" label="Title" required maxlength="200" :value="$words->title" hint="The large line under the logo." />
        <x-backend.field name="body" label="Text" type="textarea" rows="14" maxlength="20000" :value="$words->body" data-rich-text hint="The logo and the footer are added to every email." />
        <div class="settings-form__actions email-actions">
          @if ($changed)
            <button type="button" class="btn btn--secondary" data-dialog-open="email-reset-dialog">Reset to default</button>
          @endif
          <button type="submit" class="btn btn--primary">Save changes</button>
        </div>
      </form>
      @if ($when)<p class="settings-hint">Last changed {{ $when }}{{ $by ? ' by '.$by : '' }}</p>@endif
    </section>

    <section class="card" aria-labelledby="variables-title">
      <div>
        <h2 class="card__title" id="variables-title">Variables</h2>
        <p class="card__sub">Filled in when the email is sent. Press one to add it where you were typing.</p>
      </div>
      @foreach (['For this email' => $template->variables(), 'The store' => EmailTemplates::STORE_VARIABLES, 'Ready-made parts' => $template->blocks()] as $title => $names)
        <div>
          <h3 class="email-vars__title">{{ $title }}</h3>
          @if ($title === 'Ready-made parts')<p class="settings-hint">Only in the text, each on a line of its own. A part that doesn’t apply to an email is left out.</p>@endif
          <ul class="email-vars">
            @foreach ($names as $name => $meaning)
              <li><button type="button" class="email-var" data-insert="{{ '{'.'{'.$name.'}'.'}' }}" @if ($title === 'Ready-made parts') data-block @endif><code>{{ '{'.'{'.$name.'}'.'}' }}</code><small>{{ $meaning }}{{ $name === $template->requiredBlock() ? '. Must stay in the text' : '' }}</small></button></li>
            @endforeach
          </ul>
        </div>
      @endforeach
    </section>
  </div>

  <div class="stack email-side">
    <section class="card" aria-labelledby="preview-title">
      <div class="email-preview__head">
        <h2 class="card__title" id="preview-title">Preview</h2>
        <div class="email-widths" role="group" aria-label="Width of the preview" data-email-widths hidden>
          <button type="button" class="btn btn--sm btn--secondary" aria-pressed="true" data-width="">Desktop</button>
          <button type="button" class="btn btn--sm btn--secondary" aria-pressed="false" data-width="phone">Phone</button>
        </div>
      </div>
      <p class="settings-hint">With made-up customers and orders. It follows what you type, also before you save.</p>
      <p class="email-preview__subject"><span>Subject</span> <strong data-preview-subject>{{ $preview->subject }}</strong></p>
      <p class="edit-field__error" role="status" data-preview-problem></p>
      {{-- Sandboxed: nothing in it can run, open or reach the Admin Panel. --}}
      <iframe class="email-preview" title="Preview of the email" sandbox srcdoc="{{ $preview->html }}" data-email-preview></iframe>
    </section>

    <section class="card" aria-labelledby="test-title">
      <div>
        <h2 class="card__title" id="test-title">Send a test</h2>
        <p class="card__sub">The words on this page, saved or not, with made-up data. Works for an email that is off too.</p>
      </div>
      <form method="post" action="{{ route('admin.emails.test', $template) }}" class="settings-form" novalidate data-email-test>
        @csrf
        <div class="edit-field">
          <label for="test-to">Send to</label>
          <span class="settings-row">
            <input id="test-to" name="to" type="email" maxlength="255" value="{{ $testTo }}" aria-describedby="test-to-error">
            <button type="submit" class="btn btn--secondary">Send test email</button>
          </span>
          <span class="edit-field__error" id="test-to-error" data-error="to"></span>
        </div>
      </form>
    </section>
  </div>
</div>

@if ($changed)
  <dialog class="dialog" id="email-reset-dialog" aria-labelledby="email-reset-title">
    <form method="post" action="{{ route('admin.emails.reset', $template) }}" class="dialog__form" data-email-leave>
      @csrf
      @method('DELETE')
      <h2 class="card__title" id="email-reset-title">Reset to the default words?</h2>
      <p>Your subject, title and text of “{{ $template->label() }}” are deleted and the original ones come back. This can’t be undone.</p>
      <div class="dialog__actions">
        <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
        <button type="submit" class="btn btn--danger-outline">Reset</button>
      </div>
    </form>
  </dialog>
@endif
@include('backend.emails.partials.off-dialog')
@endsection
