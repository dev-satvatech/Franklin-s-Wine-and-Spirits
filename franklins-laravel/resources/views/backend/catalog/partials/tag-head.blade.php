@include('backend.catalog.partials.head', [
  'title' => $tag->product_tag_name,
  'status' => $tag->product_tag_is_active ? 'Active' : 'Inactive',
  'css' => $tag->product_tag_is_active ? 'ready' : 'completed',
  'meta' => $tag->product_tag_slug,
  'view' => null,
])
