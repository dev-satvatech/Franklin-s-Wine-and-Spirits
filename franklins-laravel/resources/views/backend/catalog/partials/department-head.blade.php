@include('backend.catalog.partials.head', [
  'title' => $department->department_name,
  'status' => $department->department_is_active ? 'Active' : 'Inactive',
  'css' => $department->department_is_active ? 'ready' : 'completed',
  'meta' => '/shop/'.$department->department_slug,
  'view' => $department->department_is_active ? route('shop.department', $department->department_slug) : null,
])
