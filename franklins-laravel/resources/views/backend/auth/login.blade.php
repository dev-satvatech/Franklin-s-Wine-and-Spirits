@extends('backend.layouts.auth')

@section('title', 'Sign in')

@section('content')
<form class="card" method="post" action="{{ route('admin.login.store') }}" novalidate>
  @csrf

  <div class="card__head">
    <h1 class="card__title">Sign in</h1>
    <p class="card__lead">Manage products, orders and inventory for your stores.</p>
  </div>

  @if (session('status'))
    <div class="alert alert--success" role="status">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert--error" role="alert">Sign in didn't work. Check the details below.</div>
  @endif

  <div class="field">
    <label class="label" for="email">Email</label>
    <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="you@yourstore.com" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
    @error('email') <span class="field__error" id="email-error">{{ $message }}</span> @enderror
  </div>

  <div class="field">
    <div class="field__row">
      <label class="label" for="password">Password</label>
      <a href="{{ route('password.request') }}">Forgot password?</a>
    </div>
    <div class="password">
      <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
      <button class="password__toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
        <svg class="icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M1 1l22 22"/></svg>
      </button>
    </div>
    @error('password') <span class="field__error" id="password-error">{{ $message }}</span> @enderror
  </div>

  <label class="checkbox">
    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
    Keep me signed in on this device
  </label>

  <button class="btn btn--primary" type="submit">
    Sign in
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
  </button>

  <div class="notice">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
    <p>Staff accounts only. Accounts are created by an owner under Settings › Staff &amp; roles. Every sign-in is logged.</p>
  </div>
</form>
@endsection
