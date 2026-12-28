@extends('frontend.layouts.app')

@section('private_link', 'yes')

@section('title', ($isNew ? 'Set your password' : 'Choose a new password').' | Franklin\'s Wine and Spirits')

@include('frontend.auth.partials.head')

@section('content')
<main id="main" class="container auth-page">
  <section class="step auth-card" aria-labelledby="auth-title">
    <h1 class="page-title" id="auth-title">{{ $isNew ? 'Set your password' : 'Choose a new password' }}</h1>

    @include('frontend.auth.partials.messages')

    <form method="post" action="{{ route('password.update') }}" novalidate class="auth-form">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <x-frontend.field name="email" label="Email" type="email" autocomplete="email" :value="$email" required />
      <x-frontend.field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters." required autofocus />
      <x-frontend.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
      <button class="btn btn--primary btn--lg btn--block" type="submit">Save new password</button>
    </form>
  </section>
</main>
@endsection
