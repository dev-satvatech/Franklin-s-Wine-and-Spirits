@extends('frontend.layouts.app')

@section('title', 'Confirm your email | Franklin\'s Wine and Spirits')

@include('frontend.auth.partials.head')

@section('content')
<main id="main" class="container auth-page">
  <section class="step auth-card" aria-labelledby="auth-title">
    <h1 class="page-title" id="auth-title">Confirm your email</h1>

    @include('frontend.auth.partials.messages')

    <p>We've sent a link to <strong>{{ auth()->user()->email }}</strong>. Open it to confirm your email address and finish setting up your account.</p>
    <p>No email? Check your spam folder, or send a new link.</p>

    <form method="post" action="{{ route('verification.send') }}">
      @csrf
      <button class="btn btn--primary btn--lg btn--block" type="submit">Send a new link</button>
    </form>

    <form method="post" action="{{ route('logout') }}" class="auth-switch">
      @csrf
      <button class="btn btn--outline" type="submit">Sign out</button>
    </form>
  </section>
</main>
@endsection
