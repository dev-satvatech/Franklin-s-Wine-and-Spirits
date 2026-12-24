<h1 class="page-title" tabindex="-1">Account Details</h1>

<section class="panel account-card" aria-labelledby="profile-title">
  <h2 class="account-card__title" id="profile-title">Personal information</h2>
  <form method="post" action="{{ route('account.profile.update') }}" novalidate data-account-form>
    @csrf
    @method('PATCH')
    @include('frontend.account.partials.form-errors', ['bag' => 'profile'])
    <div class="field-grid">
      <x-frontend.field bag="profile" name="first_name" label="First name" :value="$user->user_first_name" autocomplete="given-name" maxlength="100" required />
      <x-frontend.field bag="profile" name="last_name" label="Last name" :value="$user->user_last_name" autocomplete="family-name" maxlength="100" required />
      <div class="field-wrap">
        <label class="field-wrap__label" for="account-email">Email</label>
        {{-- No name attribute: it is never sent. --}}
        <input class="field" id="account-email" type="email" value="{{ $user->email }}" readonly aria-describedby="account-email-hint">
        <p class="field-wrap__hint" id="account-email-hint">Your email can't be changed here.</p>
      </div>
      <x-frontend.field bag="profile" name="phone" label="Phone" type="tel" :value="$user->user_phone" autocomplete="tel" optional maxlength="20" />

      @php
        $bag = $errors->getBag('profile');
        $dobError = $bag->first('dob_month') ?: $bag->first('dob_day') ?: $bag->first('dob_year');
      @endphp
      <fieldset class="dob field-wrap--wide" data-dob aria-describedby="dob-hint{{ $dobError ? ' dob-error' : '' }}">
        <legend class="field-wrap__label">Date of birth</legend>
        <p class="field-wrap__hint" id="dob-hint">You must be 21 or older to have an account.</p>
        <div class="dob__fields">
          @foreach ([['month', 'Month', 'MM', 2, 'm'], ['day', 'Day', 'DD', 2, 'd'], ['year', 'Year', 'YYYY', 4, 'Y']] as [$part, $label, $placeholder, $length, $format])
            @php($saved = $user->user_dob?->format($format))
            <div class="field-wrap">
              <label class="field-wrap__label field-wrap__label--sm" for="dob-{{ $part }}">{{ $label }}</label>
              <input class="field" id="dob-{{ $part }}" name="dob_{{ $part }}" type="text" inputmode="numeric" maxlength="{{ $length }}" placeholder="{{ $placeholder }}" autocomplete="bday-{{ $part }}" value="{{ $bag->any() ? old('dob_'.$part, $saved) : $saved }}" required @if ($dobError) aria-invalid="true" @endif>
            </div>
          @endforeach
        </div>
        @if ($dobError)
          <p class="field-wrap__error" id="dob-error">{{ $dobError }}</p>
        @endif
      </fieldset>
    </div>
    <button class="btn btn--primary" type="submit">Save changes</button>
  </form>
</section>

<section class="panel account-card" aria-labelledby="password-title">
  <h2 class="account-card__title" id="password-title">Change password</h2>
  <form method="post" action="{{ route('account.password.update') }}" novalidate data-account-form>
    @csrf
    @method('PUT')
    @include('frontend.account.partials.form-errors', ['bag' => 'password'])
    {{-- Tells password managers which account this is. --}}
    <input class="visually-hidden" type="email" value="{{ $user->email }}" autocomplete="username" readonly tabindex="-1" aria-hidden="true">
    <div class="field-grid">
      <div class="field-wrap--wide"><x-frontend.field bag="password" name="current_password" label="Current password" type="password" autocomplete="current-password" :reveal="true" required /></div>
      <div>
        <x-frontend.field bag="password" name="new_password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters." :reveal="true" required />
        <x-frontend.password-strength for="new-password" personal="first-name last-name account-email" />
      </div>
      <x-frontend.field bag="password" name="new_password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" hint="Type it again." :reveal="true" required />
    </div>
    <p class="account-panel__note">Changing your password signs you out on every device, including this one. You then sign in with the new password.</p>
    <button class="btn btn--primary" type="submit">Change password</button>
  </form>
</section>
