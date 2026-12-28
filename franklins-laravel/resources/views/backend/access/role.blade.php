{{--
  One role. $groups: PermissionGroups, $has: names of the ticked permissions, $givable: names this person may change, $own: they have this
  role themselves, $people: how many have it, $blocked: why it can't be deleted, or null.
--}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-catalog', 'admin-roles']])

@php
  $new = ! $role->exists;
  $may = Gate::allows('access.manage-roles') && ! $role->isSuperAdmin();
  $givable = $may ? $givable : [];
  $has = $errors->any() ? (array) old('permissions', []) : $has;
@endphp
@section('title', $new ? 'Add role' : $role->label)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.roles.index'), 'label' => 'Back to roles'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add role', 'meta' => 'Choose what people with this role may do.'])
  @includeUnless($new, 'backend.access.partials.role-head')
</div>

<div class="detail-grid">
  <form method="post" action="{{ $new ? route('admin.roles.store') : route('admin.roles.update', $role) }}" class="role-form" data-catalog-form novalidate>
    @csrf
    @unless ($new) @method('PUT') @endunless
    <section class="card" aria-labelledby="role-title">
      <h2 class="card__title" id="role-title">Role</h2>
      <fieldset class="editable" @disabled(! $may)>
        <div class="settings-fields">
          <x-backend.field name="label" label="Name" required wide maxlength="100" :value="$role->label" />
          <x-backend.field name="description" label="Description" type="textarea" rows="2" optional maxlength="500" :value="$role->description" hint="For staff, in the list of roles." />
        </div>
      </fieldset>
    </section>

    <section class="card" aria-labelledby="permissions-title">
      <div class="card__head">
        <h2 class="card__title" id="permissions-title">Permissions</h2>
        @unless ($role->isSuperAdmin())<p class="settings-hint" data-permission-count aria-live="off">{{ count($has) }} chosen</p>@endunless
      </div>
      @if ($role->isSuperAdmin())
        <p class="settings-text">Super Admin may do everything, including what is added later. It can’t be changed.</p>
      @else
        @if ($may && $own)
          <p class="settings-text">You have this role yourself, so you can’t change what it may do. A Super Admin can.</p>
        @elseif ($role->name === \App\Models\Role::CUSTOMER)
          <p class="settings-text">Every account has this role, staff too. It only covers the customer’s own account on the website.</p>
        @elseif ($may && count($givable) < $groups->sum(fn ($group) => $group['permissions']->count()))
          <p class="settings-text">Permissions you don’t have yourself are grey. They stay as they are.</p>
        @endif
        @include('backend.access.partials.search')
        <p class="edit-field__error" data-error="permissions" id="permissions-error">{{ $errors->first('permissions') }}</p>
        <p class="permission-note" data-portal-note hidden>Without “Sign in to the Admin Panel”, the Admin Panel permissions of this role do nothing.</p>
        <p class="sr-only" role="status" data-permission-said></p>
        <x-backend.editable can="access.manage-roles" :button="$new ? 'Add role' : 'Save changes'">
          <div class="permission-groups">
            @foreach ($groups as $module => ['label' => $label, 'permissions' => $permissions])
              <fieldset class="permission-group" data-permission-group>
                <legend>{{ $label }}</legend>
                @if ($permissions->count() > 1 && $permissions->contains(fn ($permission) => in_array($permission->name, $givable, true)))
                  <label class="email-check permission-all" hidden><input type="checkbox" autocomplete="off" data-select-all>Select all<span class="sr-only"> of {{ $label }}</span></label>
                @endif
                @foreach ($permissions as $permission)
                  <label class="email-check" data-permission data-search="{{ mb_strtolower($label.' '.$permission->label.' '.$permission->description.' '.$permission->name) }}">
                    <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" autocomplete="off" @checked(in_array($permission->name, $has, true)) @disabled(! in_array($permission->name, $givable, true))
                      data-module="{{ $module }}" @if ($needs = \App\Services\Access\PermissionCatalog::needs($permission->name)) data-needs="{{ $needs }}" @endif>
                    <span>{{ $permission->label }}@if ($permission->description)<small>{{ $permission->description }}</small>@endif</span>
                  </label>
                @endforeach
              </fieldset>
            @endforeach
          </div>
        </x-backend.editable>
      @endif
    </section>
  </form>

  <div class="stack">
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">About roles</h2>
      @unless ($new)
        <dl class="kv kv--rows">
          <div><dt>People with it</dt><dd>{{ number_format($people) }}</dd></div>
          <div><dt>Name in the code</dt><dd>{{ $role->name }}</dd></div>
        </dl>
      @endunless
      <p class="settings-text">Changes count from the next page someone opens. Rules of the store still hold for every role, such as the 21+ ID check.</p>
    </section>
    @unless ($new || $role->is_built_in)
      @include('backend.catalog.partials.delete-card', [
        'can' => 'access.manage-roles', 'url' => route('admin.roles.destroy', $role), 'noun' => 'role', 'name' => $role->label, 'blocked' => $blocked, 'note' => 'Nobody has it.',
      ])
    @endunless
  </div>
</div>
@endsection
