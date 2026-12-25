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
<main id="main" class="container error-page">
  <h1 class="error-page__code"><span class="visually-hidden">Error </span>404<span class="visually-hidden">: page not found</span></h1>
  <p class="error-page__title">Oops! The page you're looking for could not be found.</p>
  <p class="error-page__text">It may have moved, or the address may be mistyped. Search for a product below, or head back to the shop.</p>
  <x-frontend.search class="error-page__search" id="page-search" list-id="page-search-suggestions" aria-label="Find a product" />
</main>
@endsection
