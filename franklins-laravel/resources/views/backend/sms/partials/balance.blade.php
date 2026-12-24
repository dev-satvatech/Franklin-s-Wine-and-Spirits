{{-- What is left on the chosen provider's account. admin-sms-balance.js asks for it after the page is there, so a slow provider never holds
    up the page. Nothing without a provider that is set up and can tell. --}}
@php($account = app(\App\Services\Sms\SmsGateway::class)->provider())
@if ($account instanceof \App\Services\Sms\ReadsSmsBalance)
  <p class="sms-balance" data-sms-balance="{{ route('admin.sms.balance') }}">
    <span>{{ $account::label() }} balance</span>
    <span class="sms-balance__status" role="status">
      <strong data-sms-balance-text>Loading…</strong>
      <span class="pill pill--warning" data-sms-balance-low hidden><x-backend.icon name="alert" class="icon" />Low balance. Add funds in {{ $account::label() }}</span>
    </span>
    <button type="button" class="btn btn--sm btn--link" data-sms-balance-refresh>Refresh<span class="sr-only"> balance</span></button>
  </p>
@endif
