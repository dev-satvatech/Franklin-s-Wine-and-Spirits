@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-notifications']])

@section('title', 'Staff announcements')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Staff announcements</h1>
    <p class="page-head__meta">Messages to everyone who uses the Admin Panel. Customers never see them.</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--primary" href="{{ route('admin.announcements.create') }}">New announcement</a>
  </div>
</div>

<section class="card card--table" aria-label="Announcements">
  <div data-live-region>
    @include('backend.announcements.partials.list')
  </div>
</section>

@include('backend.partials.confirm-dialog')
@endsection
