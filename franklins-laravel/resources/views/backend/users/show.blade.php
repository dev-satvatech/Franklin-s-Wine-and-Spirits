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
      @can('block-user', $person)
        @if ($person->isBlocked())
          <form method="post" action="{{ route('admin.users.unblock', $person) }}">
            @csrf
            <button type="submit" class="btn btn--secondary btn--block">Unblock user</button>
          </form>
        @else
          <button type="button" class="btn btn--danger-outline btn--block" data-dialog-open="block-dialog">Block user</button>
        @endif
      @endcan
      @if ($isCustomer && Gate::allows('customers.view'))
        <p class="settings-text">{{ Gate::allows('manage-customer', $person) && Gate::denies('block-user', $person) ? 'Orders and blocking are on the customer page.' : 'Orders are on the customer page.' }}</p>
        <a class="btn btn--secondary btn--block" href="{{ route('admin.customers.show', $person) }}">Open customer page</a>
      @endif
    </section>
  </div>
</div>

@if (! $person->isBlocked() && Gate::allows('block-user', $person))
  <dialog class="dialog" id="block-dialog" aria-labelledby="block-title">
    <form method="post" action="{{ route('admin.users.block', $person) }}" class="dialog__form" data-catalog-form novalidate>
      @csrf
      <h2 class="card__title" id="block-title">Block {{ $person->fullName() }}?</h2>
      <p>They will be signed out on every device and can’t sign in to the shop or the Admin Panel until a Super Admin unblocks them. Their orders stay as they are.</p>
      <x-backend.field bag="block" name="blocked_note" label="Note" type="textarea" optional maxlength="500" hint="Why the account is blocked. Only staff who can open the Users pages see it." />
      <div class="dialog__actions">
        <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
        <button type="submit" class="btn btn--danger-outline">Block user</button>
      </div>
    </form>
  </dialog>
@endif
@endsection
