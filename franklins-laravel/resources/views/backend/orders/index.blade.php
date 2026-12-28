@extends('backend.layouts.app', ['css' => ['admin-orders'], 'js' => ['admin-list', 'admin-orders']])

@section('title', 'Orders')

{{-- Buttons marked "Coming later" are in the design but are not built yet. --}}
@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Orders</h1>
    <p class="page-head__meta">Pickup and delivery orders from the website. New orders need accepting.</p>
  </div>
  <div class="page-head__actions">
    <button type="button" class="btn btn--secondary sound-toggle" aria-pressed="false" disabled title="Coming later: a sound when a new order comes in">
      <x-backend.icon name="sound-off" class="icon sound-toggle__off" />
      <span class="sound-toggle__label">Sound off</span>
    </button>
    @include('backend.partials.refresh', ['label' => 'Refresh orders'])
    @can('orders.export')
      <a class="btn btn--secondary" href="{{ route('admin.orders.export', $filters->tabQuery($filters->status)) }}" data-export title="The orders in this list, on every page">
        <x-backend.icon name="download" class="icon" style="width:16px;height:16px" />
        Export CSV
      </a>
    @endcan
  </div>
</div>

<div data-order-tabs>
  @include('backend.orders.partials.tabs')
</div>

<section class="card card--table" aria-label="Orders list">
  @include('backend.orders.partials.filters')

  @can('orders.process')
  <form class="bulk" method="post" action="{{ route('admin.orders.bulk.next') }}" data-bulk hidden>
    @csrf
    <span class="bulk__count"><strong data-selected-count>0</strong> selected</span>
    <button type="submit" class="btn btn--sm btn--primary">Next Status</button>
    <label class="email-check"><input type="checkbox" name="email_customer" value="1" checked> Email customers</label>
    <button type="button" class="btn btn--sm btn--link" data-clear-selection>Clear</button>
  </form>
  @endcan

  <div data-order-list>
    @include('backend.orders.partials.list')
  </div>
</section>
@endsection
