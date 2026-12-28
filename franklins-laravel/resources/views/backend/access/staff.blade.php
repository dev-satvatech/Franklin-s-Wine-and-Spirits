{{-- The Staff tab. $staff: a page of accounts with a role, and what partials/staff-found needs --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-list', 'admin-staff']])

@section('title', 'Staff')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Staff & Roles</h1>
    <p class="page-head__meta">Everyone who works in the store, and their roles.</p>
  </div>
</div>

@include('backend.access.partials.tabs')

@can('access.assign-roles')
  <section class="card card--table" aria-labelledby="find-title">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="find-title">Give someone a role</h2>
        <p class="settings-text">Find their account. Someone new first creates an ordinary account on the website and confirms the email address.</p>
      </div>
    </div>
    {{-- A plain GET form. admin-search.js suggests accounts while typing; admin-staff.js shows what Enter finds without reloading. --}}
    <form class="filters" method="get" action="{{ route('admin.staff.index') }}" autocomplete="off" data-staff-search>
      <div class="filters__search" data-live-search data-min-length="{{ $minLength }}">
        <x-backend.icon name="search" />
        <label for="staff-search" class="sr-only">Name, email or phone</label>
        <input id="staff-search" name="q" type="search" maxlength="100" value="{{ $search }}" placeholder="Name, email or phone">
        @include('backend.partials.suggestions', ['id' => 'staff-suggestions', 'label' => 'Accounts found'])
      </div>
      <noscript><button type="submit" class="btn btn--secondary">Find</button></noscript>
    </form>
    <div data-staff-found>
      @include('backend.access.partials.staff-found')
    </div>
  </section>
@endcan

<section class="card card--table" aria-labelledby="staff-title">
  <div class="card__head"><h2 class="card__title" id="staff-title">Staff</h2></div>
  @include('backend.access.partials.staff-table', ['people' => $staff])
  @include('backend.partials.pager', ['orders' => $staff, 'noun' => 'person'])
</section>
@endsection
