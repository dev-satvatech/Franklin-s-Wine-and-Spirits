{{-- Shared by the My Account pages: the sidebar beside the content, the Yes/No box and the address form box. --}}
@extends('frontend.layouts.app')

@include('frontend.auth.partials.head')

@push('meta')
  <meta name="robots" content="noindex, nofollow">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/account.css') }}?v={{ filemtime(public_path('assets/css/account.css')) }}">
@endpush

@section('content')
<main id="main" class="container account" data-account data-orders-url="{{ route('account.orders') }}">
  @include('frontend.account.partials.sidebar')
  <div class="account__content">
    @yield('account')
  </div>
</main>
{{-- Runs as soon as the tabs exist, so the right one is chosen before the page has finished loading. --}}
<script src="{{ asset('assets/js/account.js') }}?v={{ filemtime(public_path('assets/js/account.js')) }}"></script>
@endsection

@push('dialogs')
  {{-- Yes/No box for logging out and deleting an address. account.js fills in the question. --}}
  <dialog class="account-dialog account-dialog--small" aria-labelledby="confirm-title" data-confirm-dialog>
    <h2 class="account-dialog__title" id="confirm-title" data-confirm-title></h2>
    <p data-confirm-text></p>
    <div class="account-dialog__actions">
      <button class="btn btn--primary" type="button" data-confirm-yes>Yes</button>
      <button class="btn btn--outline" type="button" data-confirm-no>No</button>
    </div>
  </dialog>

  <dialog class="account-dialog" aria-labelledby="form-dialog-title" data-form-dialog>
    <div class="account-dialog__head">
      <h2 class="account-dialog__title" id="form-dialog-title" data-form-dialog-title></h2>
      <button class="icon-btn" type="button" data-form-dialog-close>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"></use></svg>
        <span class="visually-hidden">Close</span>
      </button>
    </div>
    <div data-form-dialog-body></div>
  </dialog>
@endpush
