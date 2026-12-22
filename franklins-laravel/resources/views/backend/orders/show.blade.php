@extends('backend.layouts.app', ['css' => ['admin-order'], 'js' => ['admin-order']])

@section('title', 'Order #'.$o['number'])
@section('page_class', 'page--detail')

{{--
  Buttons marked "Coming later" are in the design but are not built yet. The design's edit mode
  and courier request parts (html templates/Admin-panel/order.html) come with those features; their
  styles are already in admin-order.css.
--}}
@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.orders.index'), 'label' => 'Back to orders'])

<div class="detail-head">
  <div class="detail-head__text">
    <div class="detail-head__title-row">
      <h1 class="page-head__title">Order #{{ $o['number'] }}</h1>
      <x-backend.fulfilment :delivery="$o['delivery']" />
      <x-backend.status :status="$o['status']" />
    </div>
    <p class="page-head__meta">Placed {{ $o['placedAt'] }} · from Website · Due by {{ $o['dueAt'] }}</p>
  </div>

  <div class="detail-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh order'])
    @if (in_array($o['status'], [\App\Enums\OrderStatus::Received, \App\Enums\OrderStatus::BeingPacked], true))
      <button type="button" class="btn btn--secondary" disabled title="Coming later">
        <x-backend.icon name="edit" class="icon" style="width:16px;height:16px" />
        Edit order
      </button>
    @endif
    <button type="button" class="btn btn--secondary" data-print>
      <x-backend.icon name="print" class="icon" style="width:16px;height:16px" />
      Print
    </button>
    <div class="menu">
      <button type="button" class="btn btn--secondary btn--icon" data-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="More actions">
        <x-backend.icon name="more" class="icon" />
      </button>
      <div class="menu__list" role="menu" hidden>
        @can('refund-orders')
          <button type="button" role="menuitem" @if ($o['canRefund']) data-dialog-open="refund-dialog" @else disabled title="Only a paid order that is completed or cancelled can be refunded" @endif>Refund</button>
        @endcan
        <button type="button" role="menuitem" disabled title="Coming later">Resend confirmation email</button>
        <button type="button" role="menuitem" class="is-danger" @if ($o['canCancel']) data-dialog-open="cancel-dialog" @else disabled title="Only New, Preparing and Ready for pickup orders can be cancelled" @endif>Cancel order</button>
      </div>
    </div>
    @if ($o['next'])
      @include('backend.orders.partials.email-customer', ['form' => 'next-step'])
      <button type="submit" form="next-step" class="btn btn--primary" data-next>{{ match ($o['nextAction']) { 'Accept' => 'Accept order', 'Delivered' => 'Mark delivered', 'Picked up' => 'Mark picked up', default => $o['nextAction'] } }}</button>
    @endif
  </div>
</div>

@if ($o['next'])
  <form id="next-step" method="post" action="{{ route('admin.orders.advance', $o['number']) }}" data-once>
    @csrf
    <input type="hidden" name="status" value="{{ $o['next']->value }}">
  </form>
@endif

<section class="card progress" aria-label="Order progress">
  <ol class="steps">
    @foreach ($o['steps'] as $step)
      <li @class(['step', 'is-done' => $step['done'], 'is-current' => $step['current']]) @if ($step['current']) aria-current="step" @endif>
        <span class="step__dot"><span class="step__num">{{ $loop->iteration }}</span><x-backend.icon name="check" width="3" class="step__check" /></span>
        <span class="step__text"><span class="step__label">{{ $step['label'] }}</span><span class="step__time">{{ $step['time'] }}</span></span>
      </li>
    @endforeach
  </ol>
</section>

<div class="detail-grid">
  <div class="stack">
    @include('backend.orders.partials.items')
    @include('backend.orders.partials.'.($o['delivery'] ? 'delivery' : 'pickup'))
    @include('backend.orders.partials.activity')
  </div>
  <div class="stack">
    @include('backend.orders.partials.age-check')
    @include('backend.orders.partials.customer')
    @include('backend.orders.partials.payment')
    @include('backend.orders.partials.info')
  </div>
</div>

@includeWhen($o['canCancel'], 'backend.orders.partials.cancel-dialog')
@can('refund-orders')
  @includeWhen($o['canRefund'], 'backend.orders.partials.refund-dialog')
@endcan
@endsection
