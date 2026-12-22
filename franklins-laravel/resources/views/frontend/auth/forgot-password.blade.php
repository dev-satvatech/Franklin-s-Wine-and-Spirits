@extends('frontend.layouts.app')

@section('title', 'Reset your password | Franklin\'s Wine and Spirits')

@include('frontend.auth.partials.head')

@push('meta')
  <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<main id="main" class="container auth-page">
  <section class="step auth-card" aria-labelledby="auth-title">
    <h1 class="page-title" id="auth-title">Reset your password</h1>
    <p class="auth-card__intro">Enter the email you signed up with and we'll send you a link to choose a new password.</p>

    @include('frontend.auth.partials.messages')

    <form method="post" action="{{ route('password.email') }}" novalidate class="auth-form">
      @csrf
      <x-frontend.field name="email" label="Email" type="email" autocomplete="email" required autofocus />
      <button class="btn btn--primary btn--lg btn--block" type="submit">Send reset link</button>
    </form>

    <p class="auth-switch"><a class="auth-link" href="{{ route('login') }}">Back to sign in</a></p>
  </section>
</main>
@endsection
