@extends('frontend.layouts.app')

@section('title', 'Sign in | Franklin\'s Wine and Spirits')

@include('frontend.auth.partials.head')

@section('content')
<main id="main" class="container auth-page auth-page--split">
  <section class="step auth-card" aria-labelledby="auth-title">
    <h1 class="page-title" id="auth-title">Sign in</h1>
    <p class="auth-card__intro">You don't need an account to order. Signing in lets you see your account details.</p>

    @include('frontend.auth.partials.messages')

    <form method="post" action="{{ route('login') }}" novalidate class="auth-form" data-login-form>
      @csrf
      <x-frontend.field name="email" label="Email" type="email" autocomplete="email" required autofocus />
      <x-frontend.field name="password" label="Password" type="password" autocomplete="current-password" :reveal="true" required />

      <div class="auth-row">
        <label class="check">
          <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
          <span>Keep me signed in on this device</span>
        </label>
        <a class="auth-link" href="{{ route('password.request') }}">Forgot your password?</a>
      </div>

      <button class="btn btn--primary btn--lg btn--block" type="submit">Sign in</button>
    </form>

    <p class="auth-switch">New here? <a class="auth-link" href="{{ route('register') }}">Create an account</a></p>
  </section>

  @include('frontend.auth.partials.aside', ['heading' => 'Welcome back to Franklin\'s'])
</main>
{{-- A signed-out customer who opened /account#orders arrives here with the #orders still in the address. Put it on
     the form's address too: the browser then keeps it through the redirect after sign-in. --}}
<script>
  if (@json(array_keys(\App\Services\Account\AccountPage::TABS)).indexOf(window.location.hash.slice(1)) !== -1) {
    document.querySelector('[data-login-form]').action += window.location.hash;
  }
</script>
@endsection
