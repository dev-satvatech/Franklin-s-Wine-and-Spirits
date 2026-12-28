{{-- The Roles tab. $roles: with users_count and permissions, $permissions: how many there are, $blocked: role id => why it can't be deleted, or null --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles']])

@section('title', 'Roles')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Staff & Roles</h1>
    <p class="page-head__meta">A role is a set of permissions. Someone with two roles may do what either of them allows.</p>
  </div>
  @can('access.manage-roles')
    <div class="page-head__actions"><a class="btn btn--primary" href="{{ route('admin.roles.create') }}">Add role</a></div>
  @endcan
</div>

@include('backend.access.partials.tabs')

<section class="card card--table" aria-label="Roles">
  <div class="table-wrap">
    <table class="table table--orders table--roles">
      <thead>
        <tr>
          <th scope="col">Role</th>
          <th scope="col">Type</th>
          <th scope="col">People</th>
          <th scope="col">Permissions</th>
          <th scope="col">Admin Panel</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($roles as $role)
          <tr>
            <td class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ route('admin.roles.show', $role) }}">{{ $role->label }}</a><small>{{ $role->description }}</small></span></td>
            <td data-label="Type"><span class="pill pill--neutral">{{ $role->is_built_in ? 'Built-in' : 'Custom' }}</span></td>
            <td data-label="People">{{ number_format($role->users_count) }}</td>
            <td data-label="Permissions">{{ $role->isSuperAdmin() ? 'All' : $role->permissions->count().' of '.$permissions }}</td>
            <td data-label="Admin Panel">{{ $role->permissions->contains('name', \App\Services\Access\PermissionCatalog::PORTAL) ? 'Can sign in' : 'No access' }}</td>
            <td class="col-action">
              <div class="row-actions">
                <a class="btn btn--sm btn--secondary" href="{{ route('admin.roles.show', $role) }}">{{ Gate::allows('access.manage-roles') && ! $role->isSuperAdmin() ? 'Edit' : 'View' }}<span class="sr-only"> {{ $role->label }}</span></a>
                @can('access.manage-roles')
                  @unless ($role->isSuperAdmin())
                    <a class="btn btn--sm btn--secondary" href="{{ route('admin.roles.create', ['from' => $role]) }}">Copy<span class="sr-only"> {{ $role->label }}</span></a>
                  @endunless
                  @unless ($role->is_built_in)
                    <form method="post" action="{{ route('admin.roles.destroy', $role) }}" data-confirm-form data-confirm="Delete “{{ $role->label }}”?">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn--sm btn--danger-outline" @if ($blocked[$role->id]) disabled title="{{ $blocked[$role->id] }}" @endif>Delete<span class="sr-only"> {{ $role->label }}</span></button>
                    </form>
                  @endunless
                @endcan
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</section>
@can('access.manage-roles') @include('backend.partials.confirm-dialog') @endcan
@endsection
