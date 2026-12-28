{{-- The Staff tab. $staff: a page of accounts with a role, $search, $found: accounts that match, or null without a search, $more: there are more, $minLength --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles']])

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
    <form class="filters" method="get" action="{{ route('admin.staff.index') }}" autocomplete="off">
      <div class="filters__search">
        <x-backend.icon name="search" />
        <label for="staff-search" class="sr-only">Name or email address</label>
        <input id="staff-search" name="q" type="search" minlength="{{ $minLength }}" maxlength="100" value="{{ $search }}" placeholder="Name or email address">
      </div>
      <button type="submit" class="btn btn--secondary">Find</button>
    </form>
    @if ($found?->isNotEmpty())
      @include('backend.access.partials.staff-table', ['people' => $found])
      @if ($more)<p class="settings-hint staff-note">There are more. Type more of the name or the email address.</p>@endif
    @elseif ($search !== '')
      <p class="settings-hint staff-note" role="status">{{ $found ? 'No account matches “'.$search.'”.' : 'Type at least '.$minLength.' letters.' }}</p>
    @endif
  </section>
@endcan

<section class="card card--table" aria-labelledby="staff-title">
  <div class="card__head"><h2 class="card__title" id="staff-title">Staff</h2></div>
  @include('backend.access.partials.staff-table', ['people' => $staff])
  @include('backend.partials.pager', ['orders' => $staff, 'noun' => 'person'])
</section>
@endsection
