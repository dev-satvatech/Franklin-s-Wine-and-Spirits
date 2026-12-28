{{-- $review, with its family and user --}}
@php
  $zone = \App\Services\Settings\StoreSettings::timezone();
  $edited = $review->product_review_updated_at?->gt($review->product_review_created_at);
@endphp
<dl class="kv kv--rows">
  <div><dt>Product</dt><dd><x-backend.link can="products.view" :href="route('admin.products.show', $review->product_family_id)">{{ $review->family->product_family_name }}</x-backend.link></dd></div>
  <div><dt>Customer</dt><dd>@if ($review->user && ! $review->user->isStaff() && Gate::allows('customers.view'))<a href="{{ route('admin.customers.show', $review->user_id) }}">{{ $review->authorName() }}</a>@else{{ $review->authorName() }}@endif</dd></div>
  <div><dt>Name on the website</dt><dd>{{ $review->publicName() }}</dd></div>
  <div><dt>Written</dt><dd>{{ $review->product_review_created_at?->timezone($zone)->format('M j, Y') }}</dd></div>
  @if ($edited)
    <div><dt>Edited</dt><dd>{{ $review->product_review_updated_at->timezone($zone)->format('M j, Y') }}, by {{ $review->product_review_edited_by_staff ? 'staff' : 'the customer' }}</dd></div>
  @endif
  <div><dt>Source</dt><dd>{{ $review->product_review_added_by_staff ? 'Added by staff' : 'Written by the customer' }}</dd></div>
  <div><dt>Verified purchase</dt><dd>{{ $review->product_review_is_verified ? 'Yes' : 'No' }}</dd></div>
</dl>
