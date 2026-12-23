@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-inquiries'], 'js' => ['admin-list', 'admin-inquiries']])

@section('title', 'Weddings & Parties Inquiries')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Weddings &amp; Parties Inquiries</h1>
    <p class="page-head__meta">What customers sent with the form on the Weddings, Parties &amp; Events page.</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh the list'])
  </div>
</div>

<section class="card card--table" aria-label="Weddings &amp; Parties Inquiries">
  @include('backend.inquiries.partials.filters', ['action' => route('admin.event-inquiries.index'), 'placeholder' => 'Name, email, phone, venue or number'])
  @include('backend.inquiries.partials.bulk')
  <div data-inquiry-list data-noun="inquiry" data-nouns="inquiries" data-max="{{ $listing::MAX_SELECTED }}">
    @include('backend.inquiries.events-list')
  </div>
</section>

@include('backend.inquiries.partials.bulk-dialogs', ['route' => 'admin.event-inquiries'])
@endsection
