<nav class="tabs" aria-label="Emails">
  <a class="tab" href="{{ route('admin.emails.index') }}" @if (request()->routeIs('admin.emails.index')) aria-current="page" @endif>Templates</a>
  @can('manage-settings')
    <a class="tab" href="{{ route('admin.emails.settings.edit') }}" @if (request()->routeIs('admin.emails.settings.*')) aria-current="page" @endif>Email settings</a>
  @endcan
</nav>
