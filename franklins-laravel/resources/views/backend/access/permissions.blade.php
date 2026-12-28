{{-- The Permissions tab: a tick gives a role the permission, saved at once by admin-roles.js. $groups: PermissionGroups,
     $roles: all of them, $givable: role id => names this person may change in it, $own: roles they can't change because they have them --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-roles']])

@section('title', 'Permissions')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Staff & Roles</h1>
    <p class="page-head__meta">What someone can be allowed to do, and the roles that may.</p>
  </div>
  @can('access.manage-permissions')
    <div class="page-head__actions"><a class="btn btn--primary" href="{{ route('admin.permissions.create') }}">Add permission</a></div>
  @endcan
</div>

@include('backend.access.partials.tabs')

<section class="card card--table" aria-label="Permissions">
  @include('backend.access.partials.search')
  @can('access.manage-roles')
    <p class="settings-hint permission-hint" data-role-ticks="{{ route('admin.permissions.index') }}" data-token="{{ csrf_token() }}">Tick a role to allow it, untick it to take it away. Every tick is saved at once. Super Admin always has everything, and Customer only takes Customer account permissions.@if ($own->isNotEmpty()) You can’t change your own role ({{ $own->implode('label', ', ') }}) or give what you don’t have yourself.@endif</p>
    <noscript><p class="settings-hint permission-hint">Without JavaScript, change this on the page of the role, on the Roles tab.</p></noscript>
  @else
    <p class="settings-hint permission-hint">You can see which roles are allowed what, but not change it.</p>
  @endcan
  <div class="table-wrap">
    <table class="table table--orders table--permissions">
      <thead>
        <tr>
          <th scope="col">Permission</th>
          <th scope="col">All Roles</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      @foreach ($groups as ['label' => $label, 'permissions' => $permissions])
        <tbody data-permission-group>
          <tr class="permission-module"><th scope="rowgroup" colspan="3">{{ $label }}</th></tr>
          @foreach ($permissions as $permission)
            <tr data-permission="{{ $permission->id }}" data-search="{{ mb_strtolower($label.' '.$permission->label.' '.$permission->about().' '.$permission->name) }}">
              <td class="col-wide">
                <span class="permission-name">
                  <a class="cell-strong" href="{{ route('admin.permissions.show', $permission) }}">{{ $permission->label }}</a>
                  <span class="info-tip" data-info-tip>
                    <button type="button" class="info-tip__button" aria-label="About {{ $permission->label }}" aria-describedby="about-{{ $permission->id }}"><x-backend.icon name="info" /></button>
                    <span class="info-tip__text" role="tooltip" id="about-{{ $permission->id }}">{{ $permission->about() ?? 'No description yet.' }}</span>
                  </span>
                  @unless ($permission->is_built_in)<span class="pill pill--neutral">Custom</span>@endunless
                </span>
              </td>
              <td data-label="All Roles" class="col-wide">
                <ul class="role-ticks" aria-label="Roles for {{ $permission->label }}">
                  @foreach ($roles as $role)
                    <li><label class="email-check">
                      <input type="checkbox" autocomplete="off" data-role="{{ $role->id }}" @checked($role->isSuperAdmin() || $permission->roles->contains($role)) @disabled(! in_array($permission->name, $givable[$role->id], true))>
                      <span>{{ $role->label }}</span>
                    </label></li>
                  @endforeach
                </ul>
              </td>
              <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ route('admin.permissions.show', $permission) }}">@can('access.manage-permissions') Edit @else View @endcan<span class="sr-only"> {{ $permission->label }}</span></a></td>
            </tr>
          @endforeach
        </tbody>
      @endforeach
    </table>
  </div>
</section>
@endsection
