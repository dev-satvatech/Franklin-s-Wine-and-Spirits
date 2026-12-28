{{-- The Permissions tab: a grid of permissions and roles with a box in every cell, saved at once by admin-roles.js. $groups: PermissionGroups,
     $roles: with their permissions, $givable: role id => names this person may change in it, $own: ids of roles they can't change because they have them --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-roles']])

@section('title', 'Permissions')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Staff & Roles</h1>
    <p class="page-head__meta">What each role may do.</p>
  </div>
  @can('access.manage-permissions')
    <div class="page-head__actions"><a class="btn btn--primary" href="{{ route('admin.permissions.create') }}">Add permission</a></div>
  @endcan
</div>

@include('backend.access.partials.tabs')

<section class="card card--table" aria-label="Permissions by role">
  @include('backend.access.partials.search')
  @can('access.manage-roles')
    <p class="settings-hint permission-hint" data-role-ticks="{{ route('admin.permissions.index') }}" data-token="{{ csrf_token() }}">Tick a permission to allow it, untick it to take it away. Every change is saved at once. Super Admin always has everything, and Customer only takes Customer account permissions.@if ($own->isNotEmpty()) You can’t change your own role ({{ $roles->find($own)->implode('label', ', ') }}) or give what you don’t have yourself.@endif</p>
    <noscript><p class="settings-hint permission-hint">Without JavaScript, change this on the page of the role, on the Roles tab.</p></noscript>
  @else
    <p class="settings-hint permission-hint">You can see what each role may do, but not change it.</p>
  @endcan
  <div @class(['role-grid', 'role-grid--fits' => $roles->count() <= 6]) role="region" aria-label="Permissions and roles" tabindex="0">
    <table>
      <thead>
        <tr>
          <th scope="col">Permission</th>
          @foreach ($roles as $role)<th scope="col"><a href="{{ route('admin.roles.show', $role) }}">{{ $role->label }}</a></th>@endforeach
        </tr>
      </thead>
      @foreach ($groups as ['label' => $label, 'permissions' => $permissions])
        <tbody data-permission-group>
          <tr class="role-grid__module"><th scope="rowgroup">{{ $label }}</th><td colspan="{{ $roles->count() }}"></td></tr>
          @foreach ($permissions as $permission)
            <tr data-permission="{{ $permission->id }}" data-search="{{ mb_strtolower($label.' '.$permission->label.' '.$permission->about().' '.$permission->name) }}">
              <th scope="row">
                <div class="role-grid__name">
                  <span><a href="{{ route('admin.permissions.show', $permission) }}">{{ $permission->label }}</a>@unless ($permission->is_built_in) <span class="pill pill--neutral">Custom</span>@endunless</span>
                  <span class="info-tip" data-info-tip><button type="button" aria-label="About {{ $permission->label }}" aria-describedby="about-{{ $permission->id }}"><span aria-hidden="true">i</span></button></span>
                  <span id="about-{{ $permission->id }}" hidden>{{ $permission->about() ?? 'No description yet.' }}</span>
                </div>
              </th>
              @foreach ($roles as $role)
                <td><label><input type="checkbox" autocomplete="off" aria-label="{{ $role->label }}: {{ $permission->label }}" data-role="{{ $role->id }}" @checked($role->isSuperAdmin() || $role->permissions->contains($permission)) @disabled(! in_array($permission->name, $givable[$role->id], true))></label></td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      @endforeach
    </table>
  </div>
</section>
@endsection
