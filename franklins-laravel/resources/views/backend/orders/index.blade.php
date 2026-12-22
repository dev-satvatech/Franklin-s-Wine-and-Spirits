@use('App\Services\Admin\OrderFilters')
@use('App\Services\Admin\OrderStatusView')
@extends('backend.layouts.app', ['css' => ['admin-orders'], 'js' => ['admin-orders']])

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
    @can('export-orders')
      <button type="button" class="btn btn--secondary" disabled title="Coming later">
        <x-backend.icon name="download" class="icon" style="width:16px;height:16px" />
        Export CSV
      </button>
    @endcan
  </div>
</div>

<nav class="tabs" aria-label="Order status">
  @foreach (OrderStatusView::TABS as $tab => $status)
    <a href="{{ route('admin.orders.index', $filters->tabQuery($tab)) }}" class="tab" @if ($filters->status === $tab) aria-current="page" @endif>
      {{ OrderStatusView::label($status) }}
      <span @class(['tab__count', 'tab__count--accent' => $tab === 'new'])>{{ $counts[$tab] }}</span>
    </a>
  @endforeach
  <a href="{{ route('admin.orders.index', $filters->tabQuery(OrderFilters::ALL)) }}" class="tab" @if ($filters->status === OrderFilters::ALL) aria-current="page" @endif>
    All orders
    <span class="tab__count">{{ $counts[OrderFilters::ALL] }}</span>
  </a>
</nav>

<section class="card card--table" aria-label="Orders list">
  @include('backend.orders.partials.filters')

  <div class="bulk" hidden>
    <span class="bulk__count"><strong data-selected-count>0</strong> selected</span>
    <button type="button" class="btn btn--sm btn--secondary" disabled title="Coming later">Accept</button>
    <button type="button" class="btn btn--sm btn--secondary" disabled title="Coming later">Mark ready</button>
    <button type="button" class="btn btn--sm btn--link" data-clear-selection>Clear</button>
  </div>

  @if ($orders->isEmpty())
    <div class="empty">
      <strong>No orders here</strong>
      <span>Orders that match this status and these filters will show up here.</span>
    </div>
  @else
    <div class="table-wrap">
      <table class="table table--orders">
        <thead>
          <tr>
            <th scope="col" class="col-check"><input type="checkbox" id="check-all" aria-label="Select all orders"></th>
            <th scope="col">Order</th>
            <th scope="col">Fulfilment</th>
            <th scope="col">Customer</th>
            <th scope="col">Payment</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-num">Total</th>
            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($orders as $order)
            @include('backend.orders.partials.row')
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  <nav class="pager" aria-label="Pagination">
    <span>
      @if ($orders->total() > 0)
        Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ number_format($orders->total()) }} {{ Str::plural('order', $orders->total()) }}
      @else
        Showing 0 orders
      @endif
    </span>
    <div class="pager__buttons">
      <a class="btn btn--sm btn--secondary @if ($orders->onFirstPage()) is-disabled @endif" @if ($orders->onFirstPage()) role="link" aria-disabled="true" @else href="{{ $orders->previousPageUrl() }}" rel="prev" @endif>Previous</a>
      <a class="btn btn--sm btn--secondary @unless ($orders->hasMorePages()) is-disabled @endunless" @if ($orders->hasMorePages()) href="{{ $orders->nextPageUrl() }}" rel="next" @else role="link" aria-disabled="true" @endif>Next</a>
    </div>
  </nav>
</section>
@endsection
