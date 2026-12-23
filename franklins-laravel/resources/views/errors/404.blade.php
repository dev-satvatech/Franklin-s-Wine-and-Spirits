{{--
    404 page. Laravel shows this view, with status 404, for unknown addresses and for missing products, categories,
    orders and so on. The Admin Panel (/portal) keeps Laravel's plain 404 page: the shop's header, account menu and
    cart are not for staff.
--}}
@extends(request()->is('portal', 'portal/*') ? 'errors::minimal' : 'frontend.layouts.app')

@section('title', "Page Not Found | Franklin's Wine and Spirits")

{{-- For errors::minimal --}}
@section('code', '404')
@section('message', 'Not Found')

@push('meta')
  <meta name="robots" content="noindex, follow">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/error.css') }}?v={{ filemtime(public_path('assets/css/error.css')) }}">
@endpush

@section('content')
<main id="main">
  <div class="container error-page">
    <div class="error-card">
      <div class="error-card__art" aria-hidden="true">
        @foreach (['whiskey', 'wine', 'beer'] as $image)
          <img src="{{ asset('assets/img/categories/'.$image.'.webp') }}" alt="" width="200" height="200" decoding="async">
        @endforeach
      </div>
      <div class="error-card__body">
        <h1 class="error-card__code"><span class="visually-hidden">Error </span>404<span class="visually-hidden">: page not found</span></h1>
        <p class="error-card__title">Oops! The page you're looking for could not be found.</p>
        <p class="error-card__text">It may have moved, or the address may be mistyped. Search for a product below, or head back to the shop.</p>
        <x-frontend.search class="error-card__search" id="page-search" list-id="page-search-suggestions" aria-label="Find a product" />
        <a class="btn btn--primary btn--lg error-card__shop" href="{{ route('shop') }}">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bag"></use></svg>
          Shop Now
        </a>
      </div>
    </div>
  </div>
</main>
@endsection
