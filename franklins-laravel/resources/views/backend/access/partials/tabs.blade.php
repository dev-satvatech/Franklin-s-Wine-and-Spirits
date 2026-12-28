<nav class="tabs" aria-label="Staff &amp; Roles">
  <a class="tab" href="{{ route('admin.roles.index') }}" @if (request()->routeIs('admin.roles.*')) aria-current="page" @endif>Roles</a>
  <a class="tab" href="{{ route('admin.permissions.index') }}" @if (request()->routeIs('admin.permissions.*')) aria-current="page" @endif>Permissions</a>
</nav>
