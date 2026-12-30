{{-- The list of products, departments, categories, tags, brands, coupons or reviews. $listing: a CatalogListing, $filters, $rows, $table: the view with the rows, $add: url, label and can, $deletes: the permission to delete rows, $confirms: the permission for buttons that ask first, $tabs: a view with tabs above the list. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-catalog'], 'js' => ['admin-list', 'admin-catalog']])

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
      @can($add['can'])<a class="btn btn--primary" href="{{ $add['url'] }}">{{ $add['label'] }}</a>@endcan
    @endisset
  </div>
</div>

@isset($tabs)
  @include($tabs, ['tab' => 'site'])

@endisset
<section class="card card--table" aria-label="{{ $title }} list" data-catalog-area>
  @include('backend.catalog.partials.filters')
  <div data-catalog-list>
    @include($table)
  </div>
</section>
@if (isset($deletes) || isset($confirms))
  @can($deletes ?? $confirms)
    @include('backend.partials.confirm-dialog')
  @endcan
@endif
@endsection
