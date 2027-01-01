@use('App\Enums\DoorDashEnvironment')
@use('App\Services\Admin\DateChoice')
@use('App\Services\Admin\DoorDashFilters')
{{-- The DoorDash page, one template for both tabs. $tab: "deliveries" or "logs", $filters: DoorDashFilters, $rows: a page of DoorDashListing's rows. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-doordash'], 'js' => ['admin-list', 'admin-doordash']])
@php
  $isLogs = $tab === 'logs';
  $environment = $filters->environment;
  $address = $isLogs ? 'admin.doordash.logs' : 'admin.doordash.index';
@endphp

@section('title', $isLogs ? 'DoorDash logs' : 'DoorDash deliveries')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">DoorDash</h1>
    <p class="page-head__meta">{{ $isLogs ? 'Everything the website and DoorDash told each other. Kept for '.config('doordash.log_days').' days.' : 'Drivers booked from the order pages.' }}</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => $isLogs ? 'Refresh logs' : 'Refresh deliveries'])
  </div>
</div>

<nav class="tabs" aria-label="DoorDash">
  <a class="tab" href="{{ route('admin.doordash.index', ['environment' => $environment]) }}" @unless ($isLogs) aria-current="page" @endunless>Deliveries</a>
  @can('doordash.logs')
    <a class="tab" href="{{ route('admin.doordash.logs', ['environment' => $environment]) }}" @if ($isLogs) aria-current="page" @endif>Logs</a>
  @endcan
</nav>

{{-- Plain links: switching shows a different set, so the page is loaded again with its filters empty. --}}
<nav class="doordash-switch" aria-label="Environment">
  @foreach ([DoorDashEnvironment::Production, DoorDashEnvironment::Sandbox] as $each)
    <a href="{{ route($address, ['environment' => $each]) }}" @if ($each === $environment) aria-current="true" @endif>{{ $each->label() }}</a>
  @endforeach
</nav>
@if ($environment === DoorDashEnvironment::Sandbox)
  <p class="doordash-sandbox" role="note"><span class="pill pill--warning">Sandbox</span> These are tests. No driver came and nothing was charged.</p>
@endif

<section class="card card--table" aria-label="{{ $isLogs ? 'DoorDash logs' : 'DoorDash deliveries' }}">
  {{-- A plain GET form. admin-doordash.js applies it without reloading: when a choice changes, or on Enter or Apply. --}}
  <form class="filters" method="get" autocomplete="off" action="{{ route($address) }}" data-doordash-filters>
    <input type="hidden" name="environment" value="{{ $environment->value }}" data-default="{{ $environment->value }}">
    <div class="filters__search">
      <x-backend.icon name="search" />
      <label for="doordash-search" class="sr-only">Search</label>
      <input id="doordash-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="{{ $isLogs ? 'Order number or delivery ID' : 'Order number, delivery ID, name or phone' }}">
    </div>
    @foreach (array_filter([
        $isLogs ? ['action', 'Action', DoorDashFilters::actions(), $filters->action?->value ?? ''] : null,
        ['status', $isLogs ? 'Result' : 'Status', $isLogs ? DoorDashFilters::logStatuses() : DoorDashFilters::deliveryStatuses(), $filters->status],
        ['date', 'Date', DateChoice::CHOICES, $filters->date],
    ]) as [$name, $label, $choices, $chosen])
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

  <div data-doordash-list>
    @include('backend.doordash.partials.'.$tab)
  </div>
</section>
@endsection
