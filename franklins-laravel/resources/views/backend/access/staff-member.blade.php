{{--
  One account's roles. $person, $roles: all but Customer, $has and $givable: names, $refusal: why nothing can be changed, or null,
  $notReady: why a role can't be given yet, or null
--}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-catalog']])

@section('title', $person->fullName())
@section('page_class', 'page--detail')

@php
  $has = $errors->any() ? array_values(array_unique([...(array) old('roles', []), ...array_diff($has, $givable)])) : $has;
  $canSave = $givable && (! $notReady || $has);
  $why = Gate::allows('access.assign-roles') ? $refusal ?? $notReady : null;
@endphp
@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.staff.index'), 'label' => 'Back to staff'])
<div class="detail-head" data-part="head">
  @include('backend.access.partials.staff-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="roles-title">
    <h2 class="card__title" id="roles-title">Roles</h2>
    @if ($why)
      <p class="permission-note">{{ $why }}</p>
    @elseif (count($givable) < $roles->count() && $givable)
      <p class="settings-text">Roles that may do more than you may are grey. They stay as they are.</p>
    @endif
    <{{ $canSave ? 'form' : 'div' }} class="settings-form" @if ($canSave) method="post" action="{{ route('admin.staff.update', $person) }}" data-catalog-form novalidate @endif>
      @if ($canSave)
        @csrf
        @method('PUT')
      @endif
      <fieldset class="role-choices">
        <legend class="sr-only">Roles of {{ $person->fullName() }}</legend>
        @foreach ($roles as $role)
          @php($ticked = in_array($role->name, $has, true))
          <label class="role-choice">
            <input type="checkbox" name="roles[]" value="{{ $role->name }}" autocomplete="off" @checked($ticked) @disabled(! in_array($role->name, $givable, true) || ($notReady && ! $ticked))>
            <span><strong>{{ $role->label }}</strong>@if ($role->description)<small>{{ $role->description }}</small>@endif<small>{{ $role->isSuperAdmin() ? 'All permissions' : $role->permissions_count.' '.Str::plural('permission', $role->permissions_count) }}</small></span>
          </label>
        @endforeach
      </fieldset>
      <p class="edit-field__error" data-error="roles">{{ $errors->first('roles') }}</p>
      @if ($canSave)
        <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save roles</button></div>
      @endif
    </{{ $canSave ? 'form' : 'div' }}>
  </section>

  <div class="stack">
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">Account</h2>
      <dl class="kv kv--rows">
        <div><dt>Email address</dt><dd>{{ $person->hasVerifiedEmail() ? 'Confirmed' : 'Not confirmed' }}</dd></div>
        <div><dt>Account made</dt><dd>{{ app(\App\Services\Admin\OrderText::class)->local($person->created_at)->format('M j, Y') }}</dd></div>
      </dl>
      <p class="settings-text">With several roles, someone may do what any of them allows. Without a role that opens the Admin Panel they are signed out of it on their next click, and keep their customer account.</p>
    </section>
  </div>
</div>
@endsection
