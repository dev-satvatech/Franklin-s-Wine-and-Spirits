{{-- Only active top-level categories have a page on the website. --}}
@php($top = $category->parent_category_id === null)
@include('backend.catalog.partials.head', [
  'title' => $category->category_name,
  'status' => $category->category_is_active ? 'Active' : 'Inactive',
  'css' => $category->category_is_active ? 'ready' : 'completed',
  'meta' => implode(' › ', array_filter([$category->department->department_name, $category->parent?->category_name, $category->category_name])),
  'view' => $top && $category->category_is_active && $category->department->department_is_active
    ? route('shop.category', [$category->department->department_slug, $category->category_slug]) : null,
])
