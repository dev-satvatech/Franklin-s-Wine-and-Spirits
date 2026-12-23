@include('backend.catalog.partials.head', [
  'title' => $family->product_family_name,
  'status' => $family->product_family_status->label(),
  'css' => $family->product_family_status->css(),
  'meta' => '/product/'.$family->product_family_slug,
  'view' => $family->product_family_status === \App\Enums\ProductStatus::Published ? route('product.show', $family->product_family_slug) : null,
])
