{{-- My Profile. $person: the signed-in account --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-catalog']])

@section('title', 'My Profile')
@section('page_class', 'page--detail')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">My Profile</h1>
    <p class="page-head__meta">Your own details. They also count for your account on the website.</p>
  </div>
</div>

<div class="detail-grid">
  <div class="stack">
    <section class="card" aria-labelledby="details-title">
      <h2 class="card__title" id="details-title">Personal details</h2>
      <form class="settings-form" method="post" action="{{ route('admin.profile.update') }}" data-catalog-form novalidate>
        @csrf
        @method('PUT')
        <div class="settings-fields">
          @include('backend.profile.fields')
        </div>
        <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save profile</button></div>
      </form>
    </section>

    <section class="card" aria-labelledby="password-title">
      <h2 class="card__title" id="password-title">Change password</h2>
      <form class="settings-form" method="post" action="{{ route('admin.profile.password') }}" data-catalog-form novalidate>
        @csrf
        @method('PUT')
        {{-- Tells password managers which account this is. --}}
        <input class="sr-only" type="email" value="{{ $person->email }}" autocomplete="username" readonly tabindex="-1" aria-hidden="true">
        <div class="settings-fields">
          <x-backend.field bag="password" name="current_password" label="Current password" type="password" autocomplete="current-password" maxlength="255" required wide />
          <x-backend.field bag="password" name="new_password" label="New password" type="password" autocomplete="new-password" maxlength="255" required hint="At least 8 characters, and not a common password." />
          <x-backend.field bag="password" name="new_password_confirmation" label="New password again" type="password" autocomplete="new-password" maxlength="255" required />
        </div>
        <p class="settings-text">You will be signed out on every device, this one too. Then sign in with the new password.</p>
        <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Change password</button></div>
      </form>
    </section>
  </div>

  <div class="stack">
    <section class="card" aria-labelledby="account-title">
      <h2 class="card__title" id="account-title">Account</h2>
      <dl class="kv kv--rows">
        <div><dt>Email</dt><dd>{{ $person->email }}</dd></div>
        <div><dt>Roles</dt><dd><span class="role-pills">@foreach ($person->staffRoles() as $role)<span class="pill pill--info">{{ $role->label }}</span>@endforeach</span></dd></div>
        <div><dt>Account made</dt><dd>{{ app(\App\Services\Admin\OrderText::class)->local($person->created_at)->format('M j, Y') }}</dd></div>
      </dl>
      <p class="settings-text">Your email address and roles can’t be changed here. Ask someone who manages staff.</p>
    </section>
  </div>
</div>
@endsection
