{{-- Account home: placeholder until the account pages are scoped (D029). --}}
@extends('frontend.layouts.app')

@section('title', 'Your account | Franklin\'s Wine and Spirits')

@include('frontend.auth.partials.head')

@push('meta')
  <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<main id="main" class="container auth-page">
  <section class="step auth-card auth-card--wide" aria-labelledby="auth-title">
    <h1 class="page-title" id="auth-title">Hello, {{ $user->user_first_name }}</h1>

    @include('frontend.auth.partials.messages')

    <dl class="auth-details">
      <dt>Name</dt>
      <dd>{{ $user->user_first_name }} {{ $user->user_last_name }}</dd>
      <dt>Email</dt>
      <dd>{{ $user->email }}</dd>
      @if ($user->user_phone)
        <dt>Phone</dt>
        <dd>{{ $user->user_phone }}</dd>
      @endif
    </dl>

    <p>Saved addresses, order history and your wishlist will appear here soon.</p>

    <form method="post" action="{{ route('logout') }}">
      @csrf
      <button class="btn btn--outline" type="submit">Sign out</button>
    </form>
  </section>
</main>
@endsection
