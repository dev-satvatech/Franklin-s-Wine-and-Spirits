{{-- The Permissions tab: a row for each role with a box for every permission, saved at once by admin-roles.js. $groups: PermissionGroups,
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

<section class="card card--table card--roles" aria-label="Permissions by role">
  @include('backend.access.partials.search')
  @can('access.manage-roles')
    <p class="settings-hint permission-hint" data-role-ticks="{{ route('admin.permissions.index') }}" data-token="{{ csrf_token() }}">Tick a permission to allow it, untick it to take it away. Every change is saved at once. Grey ones can’t be changed by you.</p>
    <noscript><p class="settings-hint permission-hint">Without JavaScript, change this on the page of the role, on the Roles tab.</p></noscript>
  @else
    <p class="settings-hint permission-hint">You can see what each role may do, but not change it.</p>
  @endcan
  <table class="role-table">
    <thead><tr><th scope="col">Role</th><th scope="col">Permissions</th></tr></thead>
    <tbody>
      @foreach ($roles as $role)
        @php($has = $role->permissions->modelKeys())
        <tr data-role-row>
          <th scope="row">
            <div class="role-table__role">
              <a class="cell-strong" href="{{ route('admin.roles.show', $role) }}">{{ $role->label }}</a>
              @if ($role->isSuperAdmin())
                <small>Always has every permission.</small>
              @elseif ($own->contains($role->id))
                <small>Your own role, so you can’t change it.</small>
              @elseif ($role->name === \App\Models\Role::CUSTOMER)
                <small>Every account has it, so it only takes Customer account permissions.</small>
              @endif
            </div>
          </th>
          <td>
            @foreach ($groups as ['label' => $label, 'permissions' => $permissions])
              <div class="role-module" role="group" aria-label="{{ $role->label }}: {{ $label }}" data-permission-group>
                <span class="role-module__name" aria-hidden="true">{{ $label }}</span>
                <ul>
                  @foreach ($permissions as $permission)
                    <li data-permission="{{ $permission->id }}" data-search="{{ mb_strtolower($role->label.' '.$label.' '.$permission->label.' '.$permission->name) }}">
                      <label class="email-check"><input type="checkbox" autocomplete="off" data-role="{{ $role->id }}" @checked($role->isSuperAdmin() || in_array($permission->id, $has, true)) @disabled(! in_array($permission->name, $givable[$role->id], true))><span>{{ $permission->label }}</span></label>
                      <span class="info-tip" data-info-tip><button type="button" aria-label="About {{ $permission->label }}" aria-describedby="about-{{ $permission->id }}"><span aria-hidden="true">i</span></button></span>
                    </li>
                  @endforeach
                </ul>
              </div>
            @endforeach
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</section>

{{-- The page of every permission. The "i" shows the descriptions from here. --}}
<details class="card permission-list">
  <summary>Names and descriptions of the permissions</summary>
  @foreach ($groups as ['label' => $label, 'permissions' => $permissions])
    <h2>{{ $label }}</h2>
    <ul>
      @foreach ($permissions as $permission)
        <li>
          <a href="{{ route('admin.permissions.show', $permission) }}">{{ $permission->label }}</a>@unless ($permission->is_built_in) <span class="pill pill--neutral">Custom</span>@endunless
          <span id="about-{{ $permission->id }}">{{ $permission->about() ?? 'No description yet.' }}</span>
        </li>
      @endforeach
    </ul>
  @endforeach
</details>
@endsection
