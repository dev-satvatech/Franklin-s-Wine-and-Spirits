@extends('backend.layouts.app', ['css' => ['admin-dashboard'], 'js' => ['admin-dashboard']])

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $greeting }}, {{ $admin->user_first_name }}</h1>
    <p class="page-head__meta">
      <span class="pill pill--dot pill--{{ $storeOpen ? 'success' : 'danger' }}">{{ $storeOpen ? 'Store open' : 'Store closed' }}</span>
      {{ $now->format('l, F j') }} · {{ config('store.name') }}
    </p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh dashboard'])
    <div class="segmented" role="group" aria-label="Date range">
      <button type="button" data-range="today" aria-pressed="true">Today</button>
      <button type="button" data-range="week" aria-pressed="false">7 days</button>
      <button type="button" data-range="month" aria-pressed="false">30 days</button>
    </div>
  </div>
</div>

<section class="kpis" aria-label="Key numbers">
  @foreach (['sales' => 'Online sales', 'orders' => 'Orders', 'aov' => 'Average order', 'fees' => 'Delivery fees'] as $key => $label)
    @php($card = $ranges['today'][$key])
    <article class="card kpi">
      <span class="kpi__label">{{ $label }}</span>
      <div class="kpi__row">
        <span class="kpi__value" data-kpi="{{ $key }}">{{ $card['value'] }}</span>
        <span class="pill pill--{{ $card['up'] ? 'success' : 'danger' }}" data-kpi-delta="{{ $key }}" @if ($card['delta'] === null) hidden @endif>{{ $card['delta'] }}</span>
      </div>
      <span class="kpi__note" data-kpi-note="{{ $key }}">{{ $card['note'] }}</span>
    </article>
  @endforeach
</section>
{{-- The same four cards for each date range; admin-dashboard.js switches between them. --}}
<script type="application/json" data-kpi-ranges>@json($ranges)</script>

<div class="split split--stretch">
  @include('backend.dashboard.partials.sales-chart')
  @include('backend.dashboard.partials.order-queue')
</div>

<div class="split">
  @include('backend.dashboard.partials.recent-orders')

  <div class="stack">
    @include('backend.dashboard.partials.pos-sync')
    @include('backend.dashboard.partials.needs-attention')
  </div>
</div>
@endsection
