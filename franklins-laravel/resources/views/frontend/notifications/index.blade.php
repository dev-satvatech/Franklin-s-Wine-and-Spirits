{{-- Store news for everyone (/notifications). $notifications: App\Services\Notifications\SiteNotifications::published() --}}
@extends('frontend.layouts.app')

@php
  $metaTitle = "Notifications | Franklin's Wine and Spirits";
  $metaDescription = "News and updates from Franklin's Wine and Spirits in Lebanon, TN.";
@endphp

@section('title', $metaTitle)

@push('meta')
  <meta name="description" content="{{ $metaDescription }}">
  <link rel="canonical" href="{{ route('notifications') }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ route('notifications') }}">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/notifications.css') }}?v={{ filemtime(public_path('assets/css/notifications.css')) }}">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/notifications.js') }}?v={{ filemtime(public_path('assets/js/notifications.js')) }}" defer></script>
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        <li><span aria-current="page">Notifications</span></li>
      </ol>
    </nav>
    <h1 class="page-title">Notifications</h1>
  </div>

  <section class="section section--last" aria-label="Notifications">
    <div class="container">
      @if ($notifications->isEmpty())
        <p class="news-empty">There are no notifications right now. Check back soon.</p>
      @else
        <ul class="news-grid" role="list" data-news>
          @include('frontend.notifications.partials.cards')
        </ul>
        @if ($notifications->hasMorePages())
          <p class="news-more"><a class="btn btn--outline" href="{{ $notifications->nextPageUrl() }}" data-news-more>Load More</a></p>
        @endif
        <p class="visually-hidden" role="status" data-news-status></p>
      @endif
    </div>
  </section>
</main>
@endsection
