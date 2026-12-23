{{--
    Policy and legal pages (/privacy-policy and the others in config/policies.php).

    $slug, $title, $description: from config/policies.php. The text is in frontend/policies/<slug>.blade.php.
--}}
@extends('frontend.layouts.app')

@php
  $metaTitle = $title." | Franklin's Wine and Spirits";
@endphp

@section('title', $metaTitle)

@push('meta')
  <meta name="description" content="{{ $description }}">
  <link rel="canonical" href="{{ route('policy', $slug) }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $description }}">
  <meta property="og:url" content="{{ route('policy', $slug) }}">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/policy.css') }}?v={{ filemtime(public_path('assets/css/policy.css')) }}">
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        <li><span aria-current="page">{{ $title }}</span></li>
      </ol>
    </nav>
    <h1 class="page-title">{{ $title }}</h1>
  </div>

  <div class="container section--last">
    <article class="{{ $slug === 'delivery-shipping-claims' ? 'claim-page' : 'policy' }}">
      @include('frontend.policies.'.$slug)
    </article>
  </div>
</main>
@endsection
