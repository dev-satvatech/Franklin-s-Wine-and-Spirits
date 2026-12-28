{{-- Tastings & Events, as a list or a calendar. $listing, $filters, $calendarFields, $content: the view with the list or the month, and what that view needs --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-catalog', 'admin-events'], 'js' => ['admin-list', 'admin-catalog']])

@section('title', 'Tastings & Events')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Tastings &amp; Events</h1>
    <p class="page-head__meta">The store’s own events, shown on the website’s events page and home page.</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh the events'])
    @can('events.create')<a class="btn btn--primary" href="{{ route('admin.events.create') }}">Add event</a>@endcan
  </div>
</div>

<section class="card card--table" aria-label="Events" data-catalog-area>
  @include('backend.catalog.partials.filters')
  <div data-catalog-list>
    @include($content)
  </div>
</section>
@can('events.delete')
  @include('backend.partials.confirm-dialog')
@endcan
@endsection
