{{-- Adding or editing one review. $review: a ProductReview, new or with its family and user --}}
@use('App\Enums\ReviewStatus')
@php
  $new = ! $review->exists;
  $statuses = Arr::only(ReviewStatus::choices(), [ReviewStatus::Published->value, ReviewStatus::Hidden->value, ...($review->product_review_status === ReviewStatus::Pending ? [ReviewStatus::Pending->value] : [])]);
@endphp
@extends('backend.layouts.app', [
  'css' => ['admin-order', 'admin-settings', ...($new ? ['select2/select2.min.css'] : []), 'admin-catalog'],
  'js' => [...($new ? ['jquery/jquery.min.js', 'select2/select2.min.js', 'admin-search-select', 'admin-multi-select'] : []), 'admin-catalog'],
])

@section('title', $new ? 'Add review' : 'Edit review')
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.reviews.index'), 'label' => 'Back to reviews'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add review', 'meta' => 'A review a customer gave you in the store, by phone or by email.'])
  @includeUnless($new, 'backend.reviews.partials.head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Review</h2>
    <form method="post" action="{{ $new ? route('admin.reviews.store') : route('admin.reviews.update', $review) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @unless ($new)
        @method('PUT')
        <div data-part="seen" hidden>@include('backend.reviews.partials.seen')</div>
      @endunless
      <div class="settings-fields">
        @if ($new)
          <x-backend.field name="customer" label="Customer’s name" wide required :options="['' => 'Choose a customer or type a new name']" :data-search-select="route('admin.reviews.customers')" data-noun="customer" data-new-prefix="name:" hint="Search customers with an account by name or email, or type a new name. The website shows the first name and last initial." />
          <fieldset class="tag-choices edit-field--wide" aria-describedby="product-source-hint">
            <legend>Search products from</legend>
            <label class="email-check"><input type="radio" name="product_source" value="all" checked>All catalog products</label>
            <label class="email-check"><input type="radio" name="product_source" value="ordered">Unreviewed ordered products</label>
            <span class="settings-hint tag-choices__off" id="product-source-hint">Unreviewed ordered products are those the chosen customer has ordered but not reviewed yet. Without a customer from the list, they are those of all customers.</span>
          </fieldset>
          <x-backend.multi-select name="product_family_ids" label="Products" :optional="false" :options="[]" :url="route('admin.reviews.products')" send="product_source customer" placeholder="Choose one or more products" search="Search products" hint="Each product gets its own copy of the review, which you can edit or delete separately." />
        @elseif ($review->user_id === null)
          <x-backend.field name="product_review_author" label="Customer’s name" required maxlength="100" :value="$review->product_review_author" hint="The website shows the first name and last initial." />
        @endif
        <x-backend.field name="product_review_rating" label="Rating" required :options="['' => 'Choose a rating', 5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']" :value="$review->product_review_rating" />
        <x-backend.field name="product_review_status" label="Status" :options="$statuses" :value="$review->product_review_status->value" />
        <x-backend.field name="product_review_comment" label="Review" type="textarea" optional rows="7" :maxlength="$review::MAX_COMMENT" :value="$review->product_review_comment" :hint="$new ? 'In the customer’s own words.' : 'When you change the words or the rating, the website shows “Edited by the store”.'" />
      </div>
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary">{{ $new ? 'Add review' : 'Save changes' }}</button></div>
    </form>
  </section>

  <div class="stack">
  @if ($new)
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">Before you add it</h2>
      <p class="settings-text">Only add what a real customer told you. The review counts in the rating of each product. It gets the “Verified purchase” mark only for products the chosen customer has ordered on the website; a typed name never gets it.</p>
    </section>
  @else
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">About</h2>
      <div data-part="about">@include('backend.reviews.partials.about')</div>
    </section>
    @include('backend.catalog.partials.delete-card', [
      'can' => 'reviews.manage', 'url' => route('admin.reviews.destroy', $review), 'noun' => 'review', 'name' => 'Review by '.$review->authorName(), 'blocked' => null,
      'note' => 'It leaves the website and the product’s rating for good. Disable it instead to keep it here.',
    ])
  @endif
  </div>
</div>
@endsection
