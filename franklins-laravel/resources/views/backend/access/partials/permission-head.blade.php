<div class="detail-head__text">
  <div class="detail-head__title-row">
    <h1 class="page-head__title">{{ $permission->label }}</h1>
    <span class="pill pill--neutral">{{ $permission->is_built_in ? 'Built-in' : 'Custom' }}</span>
  </div>
  <p class="page-head__meta">{{ \App\Services\Access\PermissionCatalog::moduleLabel($permission->module) }}</p>
</div>
