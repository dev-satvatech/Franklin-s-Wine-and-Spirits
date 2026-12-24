{{-- The list of products, departments, categories, tags or reviews. $listing: a CatalogListing, $filters, $rows, $table: the view with the rows. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog'], 'js' => ['admin-list', 'admin-catalog']])

@section('title', $title)

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $title }}</h1>
    <p class="page-head__meta">{{ $intro }}</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh the list'])
    @isset($add)
      <a class="btn btn--primary" href="{{ $add['url'] }}">{{ $add['label'] }}</a>
    @endisset
  </div>
</div>

<section class="card card--table" aria-label="{{ $title }} list" data-catalog-area>
  @include('backend.catalog.partials.filters')
  <div data-catalog-list>
    @include($table)
  </div>
</section>
@endsection
