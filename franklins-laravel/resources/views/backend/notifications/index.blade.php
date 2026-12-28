@use('App\Http\Controllers\Backend\NotificationController')
@extends('backend.layouts.app', ['css' => ['admin-notifications']])

@section('title', 'Notifications')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Notifications</h1>
    <p class="page-head__meta">What happened with orders and event bookings, new inquiries, claims that need your action, and announcements to staff.</p>
  </div>
  @can('notifications.announcements')
    <div class="page-head__actions">
      <a class="btn btn--secondary" href="{{ route('admin.announcements.create') }}">New announcement</a>
    </div>
  @endcan
</div>

<nav class="tabs" aria-label="Notifications">
  @foreach (NotificationController::TABS as $key => $label)
    <a class="tab" href="{{ route('admin.notifications.index', $key === 'orders' ? [] : ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
  @endforeach
</nav>

<section class="card card--table" aria-label="{{ NotificationController::TABS[$tab] }}">
  <div data-live-region>
    @include('backend.notifications.partials.list')
  </div>
</section>
@endsection
