<div class="detail-head__text">
  <div class="detail-head__title-row">
    <h1 class="page-head__title">{{ $role->label }}</h1>
    <span class="pill pill--neutral">{{ $role->is_built_in ? 'Built-in' : 'Custom' }}</span>
  </div>
  @if ($role->description)<p class="page-head__meta">{{ $role->description }}</p>@endif
</div>
@can('access.manage-roles')
  @unless ($role->isSuperAdmin())
    <div class="detail-head__actions"><a class="btn btn--secondary" href="{{ route('admin.roles.create', ['from' => $role]) }}">Copy this role</a></div>
  @endunless
@endcan
