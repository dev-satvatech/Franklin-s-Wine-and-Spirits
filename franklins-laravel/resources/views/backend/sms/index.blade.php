@use('App\Services\Admin\DateChoice')
@use('App\Services\Admin\SmsSubscriberFilters')
@use('App\Services\Admin\SmsTemplateListing')
@use('App\Services\Sms\SmsSender')
{{-- admin-order.css has the look of the fields and the dialogs. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications', 'admin-sms'], 'js' => ['admin-list', 'admin-sms-balance', 'admin-sms', 'admin-sms-templates']])

@section('title', 'SMS notifications')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">SMS notifications</h1>
    <p class="page-head__meta">Numbers from the home page’s “Get discounts by text” form, and the messages you send them.</p>
  </div>
  <div class="page-head__actions" data-sms-pane="send-sms">
    @include('backend.partials.refresh', ['label' => 'Refresh subscribers'])
    @can('sms.send')<a class="btn btn--primary" href="#send">Write SMS</a>@endcan
  </div>
</div>

@include('backend.sms.partials.tabs')

<div class="sms-pane" data-sms-pane="send-sms">
<section class="card card--table" aria-label="Subscribers">
  {{-- A plain GET form. admin-sms.js applies it without reloading: when a choice changes, or on Enter or Apply. --}}
  <form class="filters" method="get" autocomplete="off" action="{{ route('admin.sms.index') }}" data-sms-filters>
    <div class="filters__search">
      <x-backend.icon name="search" />
      <label for="sms-search" class="sr-only">Search by mobile number</label>
      <input id="sms-search" name="q" type="search" inputmode="tel" maxlength="30" value="{{ $filters->search }}" placeholder="Mobile number">
    </div>
    @foreach ([
        ['status', 'Status', SmsSubscriberFilters::statuses(), $filters->status?->value ?? ''],
        ['customer', 'Customer', SmsSubscriberFilters::CUSTOMERS, $filters->customer],
        ['date', 'Subscribed on', DateChoice::CHOICES, $filters->date],
    ] as [$name, $label, $choices, $chosen])
      <label class="select">
        <span class="sr-only">{{ $label }}</span>
        <select name="{{ $name }}">
          @foreach ($choices as $value => $text)
            <option value="{{ $value }}" @selected($value === $chosen)>{{ $text }}</option>
          @endforeach
        </select>
      </label>
    @endforeach
    <div class="filters__dates" data-custom-dates @if ($filters->date !== 'custom') hidden @endif>
      <label for="date-from">From</label>
      <input id="date-from" name="from" type="date" value="{{ $filters->from }}">
      <label for="date-to">to</label>
      <input id="date-to" name="to" type="date" value="{{ $filters->to }}">
      <button type="submit" class="btn btn--secondary">Apply</button>
    </div>
    <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
  </form>

  @can('sms.send')
  <div class="bulk" data-bulk hidden>
    <span class="bulk__count"><strong data-selected-count>0</strong> selected</span>
    <button type="button" class="btn btn--sm btn--primary" data-write>Write SMS</button>
    <button type="button" class="btn btn--sm btn--danger-outline" data-unsubscribe-open>Mark as unsubscribed</button>
    <button type="button" class="btn btn--sm btn--link" data-clear-selection>Clear</button>
  </div>
  @endcan

  <div data-sms-list>
    @include('backend.sms.partials.list')
  </div>
</section>

@can('sms.send')
<section class="card news-form" id="send" aria-labelledby="send-title">
  <div class="sms-send__head">
    <h2 class="card__title" id="send-title">Send SMS</h2>
    @include('backend.sms.partials.balance')
  </div>
  @unless ($provider)
    <div class="callout">
      <x-backend.icon name="message" class="icon" />
      <span><strong>No SMS provider is set up yet, so messages can’t be sent.</strong> Sign-ups are saved in the meantime. Choose a provider and enter its details on the <x-backend.link can="storeback.integrations" :href="route('admin.storeback.integrations').'#sms-provider-card'">Third-Party Integrations page</x-backend.link>.</span>
    </div>
  @endunless

  <form method="post" action="{{ route('admin.sms.messages.store') }}" class="settings-form" data-sms-form data-eligible="{{ $eligible }}" data-opt-out="{{ SmsSender::OPT_OUT }}">
    @csrf
    <fieldset class="choices">
      <legend>Send to</legend>
      <label class="choice">
        <input type="radio" name="recipients" value="selected" checked>
        <span><strong>Selected subscribers (<span class="sms-count" data-selected-count>0</span>)</strong><small>Tick them in the list above. Your selection stays while you search, filter or change pages.</small></span>
      </label>
      <label class="choice">
        <input type="radio" name="recipients" value="all">
        <span><strong>All subscribers (<span class="sms-count" data-eligible-count>{{ $eligible }}</span>)</strong><small>Everyone who is subscribed, whatever the list above shows. Unsubscribed numbers never get messages.</small></span>
      </label>
      <label class="choice">
        <input type="radio" name="recipients" value="number">
        <span><strong>A phone number</strong><small>Type one yourself, also for a test. Any country, India included.</small></span>
      </label>
      <div class="edit-field sms-phone" data-phone hidden>
        <label for="sms-phone">Phone number with country code</label>
        <input id="sms-phone" name="phone" type="tel" inputmode="tel" autocomplete="off" maxlength="30" placeholder="+1 (615) 555-0100" aria-describedby="sms-phone-hint sms-phone-error">
        <span class="settings-hint" id="sms-phone-hint">Start with + and the country code: +1 for the US, +91 for India. Only text people who agreed to it.</span>
        <span class="edit-field__error" id="sms-phone-error" data-error="phone"></span>
      </div>
      <span class="edit-field__error" data-error="recipients"></span>
    </fieldset>

    @if ($provider?->supportsSubject())
      <div class="edit-field">
        <label for="sms-subject">Subject <span>(optional)</span></label>
        <input id="sms-subject" name="subject" type="text" maxlength="100" aria-describedby="sms-subject-error">
        <span class="edit-field__error" id="sms-subject-error" data-error="subject"></span>
      </div>
    @endif

    <div class="edit-field">
      <label for="sms-template">Template <span>(optional)</span></label>
      <select id="sms-template" autocomplete="off" aria-describedby="sms-template-hint" data-template-choices>
        @include('backend.sms.partials.template-choices')
      </select>
      <span class="settings-hint" id="sms-template-hint">Puts the template’s text in the message box. You can change it there before sending; the template stays as it is. Replace words in [BRACKETS] first.</span>
    </div>

    <div class="edit-field">
      <label for="sms-body">Message</label>
      <textarea id="sms-body" name="body" rows="4" maxlength="{{ SmsSender::MAX_LENGTH }}" aria-describedby="sms-body-hint sms-body-error"></textarea>
      <span class="settings-hint" id="sms-body-hint"><span data-length>0</span> of {{ number_format(SmsSender::MAX_LENGTH) }} characters. “{{ SmsSender::OPT_OUT }}” is added at the end unless your message says STOP. Long texts usually cost more than one message.</span>
      <span class="edit-field__error" id="sms-body-error" data-error="body"></span>
    </div>

    <div class="settings-form__actions">
      <button type="submit" class="btn btn--primary" @disabled(! $provider)>Send SMS</button>
    </div>
  </form>

  @include('backend.sms.partials.progress', ['progress' => null])
  <p data-sms-result hidden><a class="card__link" href="">See the result for each number</a></p>
</section>
@endcan

</div>

<div class="sms-pane" data-sms-pane="templates" hidden>
<section class="card card--table" id="templates-card" aria-labelledby="templates-title">
  <div class="card__head">
    <div>
      <h2 class="card__title" id="templates-title">SMS templates</h2>
      <p class="card__sub">Ready-made messages for the Send SMS tab. The title is only for staff.</p>
    </div>
    @can('sms.send')<button type="button" class="btn btn--primary" data-template-new>New template</button>@endcan
  </div>
  <form class="filters" method="get" autocomplete="off" action="{{ route('admin.sms.templates.index') }}" data-template-filters>
    <div class="filters__search">
      <x-backend.icon name="search" />
      <label for="template-search" class="sr-only">Search templates</label>
      <input id="template-search" name="q" type="search" maxlength="100" placeholder="Title or message">
    </div>
    @foreach (['changed' => ['Last changed', SmsTemplateListing::dates()], 'sort' => ['Sort by', SmsTemplateListing::SORTS]] as $name => [$label, $options])
      <label class="select">
        <span class="sr-only">{{ $label }}</span>
        <select name="{{ $name }}">
          @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
          @endforeach
        </select>
      </label>
    @endforeach
  </form>
  <span class="sr-only" role="status" data-template-status></span>
  <div class="live-list" tabindex="-1" data-template-list>
    @include('backend.sms.partials.templates')
  </div>
</section>
</div>

@can('sms.send')
<dialog class="dialog sms-template-dialog" id="template-dialog" aria-labelledby="template-dialog-title">
  <form method="post" action="{{ route('admin.sms.templates.store') }}" class="dialog__form" novalidate>
    @csrf
    <input type="hidden" name="_method" value="PUT" disabled>
    <h2 class="card__title" id="template-dialog-title">New template</h2>
    <div class="edit-field">
      <label for="template-title">Template title</label>
      <input id="template-title" name="title" type="text" maxlength="100" autocomplete="off" aria-describedby="template-title-error">
      <span class="edit-field__error" id="template-title-error" data-error="title"></span>
    </div>
    <div class="edit-field">
      <label for="template-body">Message text</label>
      <textarea id="template-body" name="body" rows="6" maxlength="{{ SmsSender::MAX_LENGTH }}" aria-describedby="template-body-hint template-body-error"></textarea>
      <span class="settings-hint" id="template-body-hint"><span data-template-length>0</span> of {{ number_format(SmsSender::MAX_LENGTH) }} characters. “{{ SmsSender::OPT_OUT }}” is added when sending. Write what changes each time as a blank, like [DATE]: a message can’t be sent until it is filled in.</span>
      <span class="edit-field__error" id="template-body-error" data-error="body"></span>
    </div>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Cancel</button>
      <button type="submit" class="btn btn--primary">Save template</button>
    </div>
  </form>
</dialog>

<dialog class="dialog" id="template-delete-dialog" aria-labelledby="template-delete-title">
  <form method="post" action="" class="dialog__form">
    @csrf
    @method('DELETE')
    <h2 class="card__title" id="template-delete-title"></h2>
    <p>This can’t be undone. Messages that were already sent stay in the history.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Delete</button>
    </div>
  </form>
</dialog>

<dialog class="dialog" id="replace-dialog" aria-labelledby="replace-title">
  <div class="dialog__form">
    <h2 class="card__title" id="replace-title">Replace your message?</h2>
    <p>The template’s text takes the place of what you wrote in the message box.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Keep my message</button>
      <button type="button" class="btn btn--primary" data-replace-yes>Replace</button>
    </div>
  </div>
</dialog>

<dialog class="dialog" id="send-dialog" aria-labelledby="send-dialog-title">
  <div class="dialog__form">
    <h2 class="card__title" id="send-dialog-title"></h2>
    <p class="note-box sms-preview" data-preview></p>
    <p>A sent text can’t be taken back.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="button" class="btn btn--primary" data-send-yes>Send now</button>
    </div>
  </div>
</dialog>

<dialog class="dialog" id="unsubscribe-dialog" aria-labelledby="unsubscribe-title">
  <form method="post" action="{{ route('admin.sms.unsubscribe') }}" class="dialog__form" data-unsubscribe-form>
    @csrf
    <h2 class="card__title" id="unsubscribe-title"></h2>
    <p>They get no more messages. You can resubscribe them later.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Unsubscribe</button>
    </div>
  </form>
</dialog>

<dialog class="dialog" id="resubscribe-dialog" aria-labelledby="resubscribe-title">
  <form method="post" action="" class="dialog__form" data-resubscribe-form>
    @csrf
    <h2 class="card__title" id="resubscribe-title"></h2>
    <p>They get text messages again. Only do this for someone who still wants them.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--primary">Resubscribe</button>
    </div>
  </form>
</dialog>
@endcan
@endsection
