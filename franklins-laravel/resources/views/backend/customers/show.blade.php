@extends('backend.layouts.app', ['css' => ['admin-order'], 'js' => ['admin-customer']])

@section('title', $c['name'])
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', $back)

<div class="person">
  <span class="person__avatar" aria-hidden="true">{{ $c['initials'] }}</span>
  <span class="person__text">
    <h1 class="page-head__title">{{ $c['name'] }}</h1>
    <span class="person__meta">{{ $c['since'] }} · {{ $c['figures']['orders'] }} {{ Str::plural('order', $c['figures']['orders']) }}</span>
  </span>
</div>

{{-- Without the orders card the other cards keep the width of a main column. --}}
<div @class(['detail-grid', 'detail-grid--customer' => Gate::allows('orders.view')])>
  <div class="stack">
    <section class="card card--first" aria-labelledby="contact-title">
      <h2 class="card__title" id="contact-title">Contact</h2>
      <div class="contact">
        <a href="mailto:{{ $c['email'] }}"><x-backend.icon name="mail" />{{ $c['email'] }}</a>
        @if ($c['phone'])
          <a href="tel:{{ $c['phoneHref'] }}"><x-backend.icon name="phone" />{{ $c['phone'] }}</a>
        @endif
      </div>
      <div class="mini-stats">
        <div><span>Total spent</span><strong>{{ $c['figures']['spent'] }}</strong></div>
        <div><span>Average order</span><strong>{{ $c['figures']['average'] }}</strong></div>
        <div><span>Last order</span><strong>{{ $c['figures']['last'] }}</strong></div>
        <div><span>Orders</span><strong>{{ $c['figures']['orders'] }}</strong></div>
      </div>
    </section>

    @if ($c['personal'])
      <section class="card" aria-labelledby="personal-title">
        <h2 class="card__title" id="personal-title">Personal details</h2>
        <dl class="kv kv--rows">
          @foreach ($c['personal'] as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
          @endforeach
        </dl>
      </section>
    @endif

    {{-- admin-customer.js puts the new content in here after each button. --}}
    @if ($c['account'])
      <section class="card" aria-labelledby="account-title" data-account>
        @include('backend.customers.partials.account', ['a' => $c['account']])
      </section>
    @endif

    <section class="card" aria-labelledby="addresses-title">
      <h2 class="card__title" id="addresses-title">Addresses</h2>
      @forelse ($c['addresses'] as $address)
        <div class="info info--card">
          <span class="info__label">{{ $address['label'] }}</span>
          @foreach ($address['lines'] as $line)
            <span class="{{ $loop->first ? 'info__strong' : 'info__text' }}">{{ $line }}</span>
          @endforeach
        </div>
      @empty
        <span class="info__text">No saved addresses.</span>
      @endforelse
    </section>
  </div>

  @can('orders.view')
  <div class="stack">
    <section class="card card--table" aria-labelledby="orders-title">
      <div class="card__head">
        <h2 class="card__title" id="orders-title">Orders</h2>
      </div>
      @if ($c['orders']->isEmpty())
        <div class="empty">
          <strong>No orders yet</strong>
          <span>This customer has an account but has not ordered.</span>
        </div>
      @else
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th scope="col">Order</th>
                <th scope="col">Type</th>
                <th scope="col">Payment</th>
                <th scope="col">Status</th>
                <th scope="col">Total</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($c['orders'] as $order)
                <tr>
                  <td><span class="cell-stack"><a class="cell-strong" href="{{ $order['url'] }}">#{{ $order['number'] }}</a><small>{{ $order['placed'] }}</small></span></td>
                  <td>{{ $order['delivery'] ? 'Delivery' : 'Pickup' }}</td>
                  <td><span class="pay pay--{{ $order['payment']['css'] }}">{{ $order['payment']['label'] }}</span></td>
                  <td><x-backend.status :status="$order['status']" /></td>
                  <td><span class="cell-stack"><span class="cell-num">{{ $order['total'] }}</span><small>{{ $order['units'] }} {{ Str::plural('item', $order['units']) }}</small></span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @include('backend.partials.pager', ['orders' => $c['orders']])
      @endif
    </section>
  </div>
  @endcan
</div>

@if ($user)
  @can('manage-customer', $user)
    @include('backend.customers.partials.dialogs', ['name' => $c['name']])
  @endcan
@endif
@endsection
