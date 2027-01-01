{{-- One DoorDash delivery. $d: DoorDashListing::delivery(), $address: OrderAddress|null, $timeline, $logs: null without the permission. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-doordash']])

@section('title', 'DoorDash delivery of order #'.$d['order'])
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.doordash.index', ['environment' => strtolower($d['environment'])]), 'label' => 'Back to DoorDash deliveries'])

<div class="detail-head">
  <div class="detail-head__text">
    <div class="detail-head__title-row">
      <h1 class="page-head__title">DoorDash delivery of order #{{ $d['order'] }}</h1>
      <span class="pill pill--dot pill--{{ $d['status']->pill() }}">{{ $d['status']->label() }}</span>
      @if ($d['sandbox'])<span class="pill pill--warning">Sandbox test</span>@endif
    </div>
    <p class="page-head__meta">Delivery ID {{ $d['externalId'] }} · Booked {{ $d['booked'] ?? '—' }}{{ $d['bookedBy'] ? ' by '.$d['bookedBy'] : '' }}</p>
  </div>
  <div class="detail-head__actions">
    <form method="post" action="{{ route('admin.doordash.refresh', $d['id']) }}" data-once>
      @csrf
      <button type="submit" class="btn btn--secondary">Refresh status</button>
    </form>
    @if ($d['trackUrl'])
      <a class="btn btn--primary" href="{{ $d['trackUrl'] }}" target="_blank" rel="noopener">Track delivery</a>
    @endif
  </div>
</div>

<div class="doordash-grid">
  <section class="card" aria-labelledby="dd-delivery">
    <h2 class="card__title" id="dd-delivery">Delivery</h2>
    <dl class="kv">
      <div><dt>Estimated pickup</dt><dd>{{ $d['pickupEta'] ?? '—' }}</dd></div>
      <div><dt>Picked up</dt><dd>{{ $d['pickedUp'] ?? '—' }}</dd></div>
      <div><dt>Estimated drop-off</dt><dd>{{ $d['dropoffEta'] ?? '—' }}</dd></div>
      <div><dt>Delivered</dt><dd>{{ $d['delivered'] ?? '—' }}</dd></div>
      <div><dt>Driver</dt><dd>{{ $d['dasher'] ?? '—' }}</dd></div>
      <div><dt>DoorDash support number</dt><dd>{{ $d['support'] ?? '—' }}</dd></div>
      @if ($d['reason'])<div><dt>Reason</dt><dd>{{ $d['reason'] }}</dd></div>@endif
    </dl>
  </section>

  <section class="card" aria-labelledby="dd-customer">
    <h2 class="card__title" id="dd-customer">Order and customer</h2>
    <dl class="kv">
      <div><dt>Order</dt><dd>@if ($d['orderUrl'])<a href="{{ $d['orderUrl'] }}">#{{ $d['order'] }}</a>@else #{{ $d['order'] }} @endif</dd></div>
      <div><dt>Customer</dt><dd>{{ $d['customer'] }}</dd></div>
      <div><dt>Phone</dt><dd>{{ $d['phone'] }}</dd></div>
      <div><dt>Delivered to</dt><dd>@if ($address){{ implode(', ', array_filter([$address->order_address_line_1, $address->order_address_line_2, $address->order_address_city, $address->order_address_state.' '.$address->order_address_postal_code])) }}@else — @endif</dd></div>
    </dl>
  </section>

  <section class="card" aria-labelledby="dd-costs">
    <h2 class="card__title" id="dd-costs">Costs</h2>
    <dl class="kv">
      <div><dt>DoorDash fee</dt><dd>{{ $d['fee'] }}</dd></div>
      @if ($d['tax'])<div><dt>Tax</dt><dd>{{ $d['tax'] }}</dd></div>@endif
      @if ($d['returnFee'])<div><dt>Return fee (estimated)</dt><dd>{{ $d['returnFee'] }}</dd></div>@endif
      <div><dt>The store pays</dt><dd><strong>{{ $d['cost'] }}</strong></dd></div>
      <div><dt>The customer’s delivery charge</dt><dd>{{ $d['customerFee'] }}</dd></div>
      <div><dt>Difference</dt><dd>{{ $d['difference'] }}</dd></div>
    </dl>
  </section>

  <section class="card" aria-labelledby="dd-timeline">
    <h2 class="card__title" id="dd-timeline">Timeline</h2>
    @if ($timeline)
      <ol class="timeline">
        @foreach ($timeline as $event)
          <li><span class="timeline__dot"></span><span class="timeline__text">{{ $event['text'] }}<small>{{ $event['time'] }}</small></span></li>
        @endforeach
      </ol>
    @else
      <p class="info__muted">DoorDash has not reported anything yet.</p>
    @endif
  </section>
</div>

@if ($logs !== null)
  <section class="card card--table" aria-labelledby="dd-logs">
    <div class="card__head"><h2 class="card__title" id="dd-logs">Logs of this delivery</h2></div>
    @if ($logs)
      @include('backend.doordash.partials.log-table', ['rows' => $logs])
    @else
      <div class="empty"><strong>No log lines</strong><span>They are deleted after {{ config('doordash.log_days') }} days.</span></div>
    @endif
  </section>
@endif
@endsection
