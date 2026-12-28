{{-- The first two tabs are parts of one page, so a half-written message stays while switching. admin-sms-templates.js shows the right one. --}}
@php($here = request()->routeIs('admin.sms.index'))
<nav class="tabs" aria-label="SMS notifications">
  <a class="tab" href="{{ $here ? '' : route('admin.sms.index') }}#send-sms" data-sms-tab="send-sms" @if ($here) aria-current="page" @endif>{{ Gate::allows('sms.send') ? 'Send SMS' : 'Subscribers' }}</a>
  <a class="tab" href="{{ $here ? '' : route('admin.sms.index') }}#templates" data-sms-tab="templates">SMS Templates</a>
  <a class="tab" href="{{ route('admin.sms.history') }}" @if (request()->routeIs('admin.sms.history')) aria-current="page" @endif>Sending history</a>
</nav>
