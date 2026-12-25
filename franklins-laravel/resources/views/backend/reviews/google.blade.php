{{-- The Google Reviews tab. Empty until Google reviews are connected. --}}
@extends('backend.layouts.app')

@section('title', 'Google Reviews')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Reviews</h1>
    <p class="page-head__meta">Reviews customers write about the store on Google.</p>
  </div>
</div>

@include('backend.reviews.partials.tabs', ['tab' => 'google'])

<section class="card" aria-label="Google Reviews">
  <div class="empty">
    <strong>Nothing here yet</strong>
    <span>Google reviews will be shown here later.</span>
  </div>
</section>
@endsection
