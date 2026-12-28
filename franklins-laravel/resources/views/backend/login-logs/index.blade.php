@use('App\Services\Admin\DateChoice')
@use('App\Services\Admin\LoginLogFilters')
@use('App\Services\Settings\LogCleanup')
@php($keepDays = app(LogCleanup::class)->days())
{{-- admin-order.css has the look of the dialog. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-login-logs'], 'js' => ['admin-list', 'admin-login-logs']])

@section('title', 'Login logs')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Login logs</h1>
    <p class="page-head__meta">Sign-ins and failed sign-ins on the website and the staff portal. Deleted automatically after {{ number_format($keepDays) }} {{ Str::plural('day', $keepDays) }}.</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh login logs'])
  </div>
</div>

<section class="card card--table" aria-label="Login logs list">
  {{-- A plain GET form. admin-login-logs.js applies it without reloading: when a choice changes, or on Enter or Apply. --}}
  <form class="filters" method="get" autocomplete="off" action="{{ route('admin.login-logs.index') }}" data-login-log-filters>
    <div class="filters__search">
      <x-backend.icon name="search" />
      <label for="login-log-search" class="sr-only">Search login logs</label>
      <input id="login-log-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="Name, email, user ID or IP address">
    </div>
    @foreach ([
        ['status', 'Login status', LoginLogFilters::STATUSES, $filters->status],
        ['portal', 'Portal', LoginLogFilters::portals(), $filters->portal?->value ?? ''],
        ['date', 'Date', DateChoice::CHOICES, $filters->date],
    ] as [$name, $label, $choices, $chosen])
      <label class="select">
        <span class="sr-only">{{ $label }}</span>
        <select name="{{ $name }}">
          @foreach ($choices as $value => $text)
            <option value="{{ $value }}" @selected($value === $chosen)>{{ $text }}</option>
          @endforeach
        </select>
      </label>
    @endforeach
    <div class="filters__dates" data-custom-dates @if ($filters->date !== 'custom') hidden @endif>
      <label for="date-from">From</label>
      <input id="date-from" name="from" type="date" value="{{ $filters->from }}">
      <label for="date-to">to</label>
      <input id="date-to" name="to" type="date" value="{{ $filters->to }}">
      <button type="submit" class="btn btn--secondary">Apply</button>
    </div>
    <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
  </form>

  @can('storeback.delete-login-logs')
  <div class="bulk" data-bulk hidden>
    <span class="bulk__count"><strong data-selected-count>0</strong> selected</span>
    <button type="button" class="btn btn--sm btn--danger-outline" data-delete-open>Delete</button>
    <button type="button" class="btn btn--sm btn--link" data-clear-selection>Clear</button>
  </div>
  @endcan

  <div data-login-log-list>
    @include('backend.login-logs.partials.list')
  </div>
</section>

@can('storeback.delete-login-logs')
<dialog class="dialog" id="delete-dialog" aria-labelledby="delete-title">
  <form method="post" action="{{ route('admin.login-logs.destroy') }}" class="dialog__form" data-delete-form>
    @csrf
    @method('DELETE')
    <h2 class="card__title" id="delete-title">Delete the selected logs?</h2>
    <p>This can’t be undone.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Delete</button>
    </div>
  </form>
</dialog>
@endcan
@endsection
