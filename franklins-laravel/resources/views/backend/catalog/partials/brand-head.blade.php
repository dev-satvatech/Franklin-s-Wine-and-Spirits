@include('backend.catalog.partials.head', [
  'title' => $brand->brand_name,
  'status' => $brand->brand_is_active ? 'Active' : 'Inactive',
  'css' => $brand->brand_is_active ? 'ready' : 'completed',
  'meta' => '/brands/'.$brand->brand_slug,
  'view' => $brand->brand_is_active ? route('brands.show', $brand->brand_slug) : null,
])
