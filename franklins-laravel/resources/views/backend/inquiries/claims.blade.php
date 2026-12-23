@extends('backend.layouts.app', ['css' => ['admin-inquiries'], 'js' => ['admin-list', 'admin-inquiries']])

@section('title', 'Delivery & Shipping Claims')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Delivery &amp; Shipping Claims</h1>
    <p class="page-head__meta">What customers sent with the Delivery &amp; Shipping Claims form.</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh the list'])
  </div>
</div>

<section class="card card--table" aria-label="Delivery &amp; Shipping Claims">
  @include('backend.inquiries.partials.filters', ['action' => route('admin.delivery-claims.index'), 'placeholder' => 'Name, email, phone, order or claim number'])
  <div data-inquiry-list>
    @include('backend.inquiries.claims-list')
  </div>
</section>
@endsection
