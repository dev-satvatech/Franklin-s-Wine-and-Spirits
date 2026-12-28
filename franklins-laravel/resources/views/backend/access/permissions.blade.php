{{-- The Permissions tab. $groups: PermissionGroups --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-roles']])

@section('title', 'Permissions')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Staff & Roles</h1>
    <p class="page-head__meta">What someone can be allowed to do, and the roles that may. Super Admin may do everything, so it isn’t listed.</p>
  </div>
  @can('access.manage-permissions')
    <div class="page-head__actions"><a class="btn btn--primary" href="{{ route('admin.permissions.create') }}">Add permission</a></div>
  @endcan
</div>

@include('backend.access.partials.tabs')

<section class="card card--table" aria-label="Permissions">
  @include('backend.access.partials.search')
  <div class="table-wrap">
    <table class="table table--orders table--permissions">
      <thead>
        <tr>
          <th scope="col">Permission</th>
          <th scope="col">Roles</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      @foreach ($groups as ['label' => $label, 'permissions' => $permissions])
        <tbody data-permission-group>
          <tr class="permission-module"><th scope="rowgroup" colspan="3">{{ $label }}</th></tr>
          @foreach ($permissions as $permission)
            @php($roles = $permission->roles->reject->isSuperAdmin()->sortBy('id'))
            <tr data-permission data-search="{{ mb_strtolower($label.' '.$permission->label.' '.$permission->description.' '.$permission->name.' '.$roles->implode('label', ' ')) }}">
              <td class="col-wide">
                <span class="cell-stack">
                  <span><a class="cell-strong" href="{{ route('admin.permissions.show', $permission) }}">{{ $permission->label }}</a>@unless ($permission->is_built_in) <span class="pill pill--neutral">Custom</span>@endunless</span>
                  @if ($permission->description)<small>{{ $permission->description }}</small>@endif
                </span>
              </td>
              <td data-label="Roles" class="col-wide">
                <span class="role-pills">
                  @forelse ($roles as $role)<a class="pill pill--info" href="{{ route('admin.roles.show', $role) }}">{{ $role->label }}</a>@empty<span class="settings-hint">No role</span>@endforelse
                </span>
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
