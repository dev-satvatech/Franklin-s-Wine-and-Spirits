{{-- $tab: "banners" (with $banners) or "pages" --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications', 'admin-banners'], 'js' => $tab === 'banners' ? ['admin-banners'] : []])

@section('title', 'Pages & Banners')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Pages &amp; Banners</h1>
    <p class="page-head__meta">What customers see on the website.</p>
  </div>
  @if ($tab === 'banners')
    <div class="page-head__actions">
      <a class="btn btn--primary" href="{{ route('admin.pages.banners.create') }}">Add banner</a>
    </div>
  @endif
</div>

<nav class="tabs" aria-label="Pages and banners">
  <a class="tab" href="{{ route('admin.pages.index') }}" @if ($tab === 'banners') aria-current="page" @endif>Banners</a>
  <a class="tab" href="{{ route('admin.pages.index', ['tab' => 'pages']) }}" @if ($tab === 'pages') aria-current="page" @endif>Pages</a>
</nav>

@if ($tab === 'pages')
  <section class="card" aria-label="Pages">
    <div class="empty">
      <strong>Nothing here yet</strong>
      <span>The website’s pages will be managed here later.</span>
    </div>
  </section>
@else
  <section class="card card--table" aria-labelledby="banners-title">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="banners-title">Homepage slider</h2>
        <p class="card__sub">Drag a banner by its handle, or use the arrows, to change the order. Changes show on the website straight away.</p>
      </div>
    </div>
    @include('backend.pages.partials.image-guide')
    <div data-live-region>
      @include('backend.pages.partials.banner-list')
    </div>
  </section>

  @include('backend.partials.confirm-dialog')
@endif
@endsection
