<nav class="tabs" aria-label="Staff &amp; Roles">
  @can('access.view-staff')<a class="tab" href="{{ route('admin.staff.index') }}" @if (request()->routeIs('admin.staff.*')) aria-current="page" @endif>Staff</a>@endcan
  @can('access.view-roles')
    <a class="tab" href="{{ route('admin.roles.index') }}" @if (request()->routeIs('admin.roles.*')) aria-current="page" @endif>Roles</a>
    <a class="tab" href="{{ route('admin.permissions.index') }}" @if (request()->routeIs('admin.permissions.*')) aria-current="page" @endif>Permissions</a>
  @endcan
</nav>
