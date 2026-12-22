{{--
    My Account: every tab on one page (App\Services\Account\AccountPage). The #hash in the address picks the tab;
    account.js shows one at a time. Without JavaScript the tabs are listed one under the other and the sidebar
    links jump to them.
--}}
@extends('frontend.account.layout')

@section('title', 'Your account | Franklin\'s Wine and Spirits')

@push('scripts')
  <script src="{{ asset('assets/js/password-strength.js') }}?v={{ filemtime(public_path('assets/js/password-strength.js')) }}" defer></script>
@endpush

@section('account')
  @foreach ($panels as $tab => $data)
    <section class="account-panel" id="{{ $tab }}" data-panel="{{ $tab }}">
      @include('frontend.account.panels.'.$tab, $data)
    </section>
  @endforeach
@endsection
