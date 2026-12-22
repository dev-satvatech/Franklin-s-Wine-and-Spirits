@extends('frontend.layouts.app')

@section('title', 'Create an account | Franklin\'s Wine and Spirits')

@include('frontend.auth.partials.head')

@push('scripts')
  <script src="{{ asset('assets/js/register.js') }}?v={{ filemtime(public_path('assets/js/register.js')) }}" defer></script>
@endpush

@section('content')
<main id="main" class="container auth-page auth-page--split">
  <section class="step auth-card auth-card--wide" aria-labelledby="auth-title">
    <h1 class="page-title" id="auth-title">Create an account</h1>
    <p class="auth-card__intro">You must be 21 or older. You can still check out as a guest without an account.</p>

    {{-- register.js puts its messages here too. --}}
    <div data-register-messages>
      @include('frontend.auth.partials.messages', ['fieldIds' => ['dob_day' => 'dob-day', 'dob_year' => 'dob-year']])
    </div>

    <form method="post" action="{{ route('register') }}" novalidate data-register-form>
      @csrf
      <div class="field-grid">
        <div class="field-wrap--half"><x-frontend.field name="first_name" label="First name" autocomplete="given-name" maxlength="100" required /></div>
        <div class="field-wrap--half"><x-frontend.field name="last_name" label="Last name" autocomplete="family-name" maxlength="100" required /></div>
        <div class="field-wrap--wide"><x-frontend.field name="email" label="Email" type="email" autocomplete="email" hint="We send a link to confirm it." required /></div>
        <div class="field-wrap--wide"><x-frontend.field name="phone" label="Mobile phone" type="tel" autocomplete="tel" optional maxlength="20" /></div>

        @php($dobError = $errors->first('dob_month') ?: $errors->first('dob_day') ?: $errors->first('dob_year'))
        <fieldset class="dob field-wrap--wide" aria-describedby="dob-hint{{ $dobError ? ' dob-error' : '' }}">
          <legend class="field-wrap__label">Date of birth</legend>
          <p class="field-wrap__hint" id="dob-hint">You must be 21 or older to create an account.</p>
          <div class="dob__fields">
            <div class="field-wrap"><label class="field-wrap__label field-wrap__label--sm" for="dob-month">Month</label><input class="field" id="dob-month" name="dob_month" type="text" inputmode="numeric" maxlength="2" placeholder="MM" autocomplete="bday-month" value="{{ old('dob_month') }}" required @if ($dobError) aria-invalid="true" @endif></div>
            <div class="field-wrap"><label class="field-wrap__label field-wrap__label--sm" for="dob-day">Day</label><input class="field" id="dob-day" name="dob_day" type="text" inputmode="numeric" maxlength="2" placeholder="DD" autocomplete="bday-day" value="{{ old('dob_day') }}" required @if ($dobError) aria-invalid="true" @endif></div>
            <div class="field-wrap field-wrap--year"><label class="field-wrap__label field-wrap__label--sm" for="dob-year">Year</label><input class="field" id="dob-year" name="dob_year" type="text" inputmode="numeric" maxlength="4" placeholder="YYYY" autocomplete="bday-year" value="{{ old('dob_year') }}" required @if ($dobError) aria-invalid="true" @endif></div>
          </div>
          @if ($dobError)
            <p class="field-wrap__error" id="dob-error">{{ $dobError }}</p>
          @endif
        </fieldset>

        <div class="field-wrap--wide"><x-frontend.field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters." :reveal="true" required />
          {{-- Shown and kept up to date by register.js; hidden without JavaScript. --}}
          <div class="strength" data-strength hidden>
            <div class="strength__bars" aria-hidden="true"><span></span><span></span><span></span></div>
            <p class="strength__text" role="status">Password strength: <span class="strength__label" data-strength-label></span> <span data-strength-tip>type a password to check it.</span></p>
          </div>
        </div>
        <div class="field-wrap--wide"><x-frontend.field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" :reveal="true" required /></div>

        <label class="check field-wrap--wide">
          <input type="checkbox" name="agree_promotions" value="1" @checked(old('agree_promotions'))>
          <span>Email me offers and news. You can unsubscribe at any time.</span>
        </label>

        <div class="field-wrap--wide">
          <button class="btn btn--primary btn--lg btn--block" type="submit">Create account</button>
        </div>
      </div>
    </form>

    <p class="auth-switch">Already have an account? <a class="auth-link" href="{{ route('login') }}">Sign in</a></p>
  </section>

  @include('frontend.auth.partials.aside', ['heading' => 'Join your neighborhood bottle shop'])
</main>
@endsection
