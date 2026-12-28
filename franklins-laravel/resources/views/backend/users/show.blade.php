{{--
  One account. $person, $canEdit, $refusal: why the details can't be changed, or null, $account: CustomerProfile::accountCard(),
  $isCustomer: has a customer page, $rolesForm: RoleAssigner::form(), only for who may give roles
--}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-catalog']])

@section('title', $person->fullName())
@section('page_class', 'page--detail')

@php($self = $person->is(auth()->user()))
@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.users.index'), 'label' => 'Back to users'])
<div class="detail-head" data-part="head">
  @include('backend.access.partials.staff-head')
</div>

<div class="detail-grid">
  <div class="stack">
    <section class="card" aria-labelledby="details-title">
      <h2 class="card__title" id="details-title">Personal details</h2>
      @if ($self)
        <p class="settings-text">This is your own account. Change your details on <a href="{{ route('admin.profile.show') }}">My Profile</a>.</p>
      @elseif ($refusal)
        <p class="permission-note">{{ $refusal }}</p>
      @endif
      <{{ $canEdit ? 'form' : 'div' }} class="settings-form" @if ($canEdit) method="post" action="{{ route('admin.users.update', $person) }}" data-catalog-form novalidate @endif>
        @if ($canEdit)
          @csrf
          @method('PUT')
        @endif
        <fieldset class="editable" @disabled(! $canEdit)>
          <div class="settings-fields">
            <x-backend.field name="email" label="Email" type="email" :value="$person->email" maxlength="255" required wide :hint="$canEdit ? 'After a change, a link to confirm the new address is sent to it.' : null" />
            @include('backend.profile.fields')
          </div>
        </fieldset>
        @if ($canEdit)
          <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save details</button></div>
        @endif
      </{{ $canEdit ? 'form' : 'div' }}>
    </section>

    @if ($canEdit)
      <section class="card" aria-labelledby="password-title">
        <h2 class="card__title" id="password-title">Reset password</h2>
        <form class="settings-form" method="post" action="{{ route('admin.users.password', $person) }}" data-catalog-form data-clear-after novalidate>
          @csrf
          @method('PUT')
          <div class="settings-fields">
            <x-backend.field bag="password" name="new_password" label="New password" type="password" autocomplete="new-password" maxlength="255" required hint="At least 8 characters, and not a common password." />
            <x-backend.field bag="password" name="new_password_confirmation" label="New password again" type="password" autocomplete="new-password" maxlength="255" required />
          </div>
          <p class="settings-text">{{ $person->fullName() }} will be signed out on every device. Nothing is emailed, so give them the new password yourself.</p>
          <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Reset password</button></div>
        </form>
      </section>
    @endif

    <section class="card" aria-labelledby="roles-title">
      <h2 class="card__title" id="roles-title">Roles</h2>
      @isset($rolesForm)
        @include('backend.access.partials.roles-form', $rolesForm)
      @else
        <span class="role-pills">@forelse ($person->staffRoles() as $role)<span class="pill pill--info">{{ $role->label }}</span>@empty<span class="pill pill--neutral">Customer</span>@endforelse</span>
      @endisset
    </section>
  </div>

  <div class="stack">
    <section class="card" aria-labelledby="account-title">
      <h2 class="card__title" id="account-title">Account</h2>
      <dl class="kv kv--rows" data-part="account">
        @include('backend.users.partials.account', ['a' => $account])
      </dl>
      @if ($isCustomer && Gate::allows('customers.view'))
        <p class="settings-text">{{ Gate::allows('manage-customer', $person) ? 'Orders and blocking are on the customer page.' : 'Orders are on the customer page.' }}</p>
        <a class="btn btn--secondary btn--block" href="{{ route('admin.customers.show', $person) }}">Open customer page</a>
      @endif
    </section>
  </div>
</div>
@endsection
