{{-- $review, with its family and user --}}
@include('backend.catalog.partials.head', [
  'title' => 'Review by '.$review->authorName(),
  'status' => $review->product_review_status->label(),
  'css' => $review->product_review_status->css(),
  'meta' => $review->family->product_family_name,
  'view' => null,
])
