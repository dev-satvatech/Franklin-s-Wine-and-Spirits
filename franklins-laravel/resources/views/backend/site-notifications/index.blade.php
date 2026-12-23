@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-notifications']])

@section('title', 'Website notifications')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Website notifications</h1>
    <p class="page-head__meta"><span>What customers see on <a href="{{ route('notifications') }}" target="_blank" rel="noopener">the website’s Notifications page</a>, newest first.</span></p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--primary" href="{{ route('admin.site-notifications.create') }}">New notification</a>
  </div>
</div>

<section class="card card--table" aria-label="Website notifications">
  <div data-live-region>
    @include('backend.site-notifications.partials.list')
  </div>
</section>

@include('backend.partials.confirm-dialog')
@endsection
