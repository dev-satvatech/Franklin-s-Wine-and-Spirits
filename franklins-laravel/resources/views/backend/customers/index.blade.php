@use('App\Services\Admin\CustomerFilters')
@extends('backend.layouts.app', ['js' => ['admin-customers']])

@section('title', 'Customers')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Customers</h1>
    <p class="page-head__meta">Everyone with an account, including accounts made at guest checkout.</p>
  </div>
</div>

<section class="card card--table" aria-label="Customers list">
  {{-- A plain GET form. admin-customers.js sends it when the status changes; Enter also works. --}}
  <form class="filters" method="get" action="{{ route('admin.customers.index') }}" data-customer-filters>
    <div class="filters__search">
      <x-backend.icon name="search" />
      <label for="customer-search" class="sr-only">Search customers</label>
      <input id="customer-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="Name, email or phone">
    </div>
    <label class="select">
      <span class="sr-only">Account status</span>
      <select name="status">
        @foreach (CustomerFilters::STATUSES as $value => $text)
          <option value="{{ $value }}" @selected($value === $filters->status)>{{ $text }}</option>
        @endforeach
      </select>
    </label>
    <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
  </form>

  @if ($customers->isEmpty())
    <div class="empty">
      <strong>No customers here</strong>
      <span>Customers that match this search and status will show up here.</span>
    </div>
  @else
    <div class="table-wrap">
      <table class="table table--orders table--customers">
        <thead>
          <tr>
            <th scope="col">Customer</th>
            <th scope="col">Phone</th>
            <th scope="col">Status</th>
            <th scope="col">Email</th>
            <th scope="col">Registered</th>
            <th scope="col">Orders</th>
            <th scope="col" class="col-num">Total spent</th>
            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($customers as $customer)
            <tr>
              <td data-label="Customer" class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ $customer['url'] }}">{{ $customer['name'] }}</a><small>{{ $customer['email'] }}</small></span></td>
              <td data-label="Phone">{{ $customer['phone'] }}</td>
              <td data-label="Status"><span class="pill pill--dot pill--{{ $customer['blocked'] ? 'danger' : 'success' }}">{{ $customer['blocked'] ? 'Blocked' : 'Active' }}</span></td>
              <td data-label="Email"><span class="pill pill--{{ $customer['verified'] ? 'success' : 'neutral' }}">{{ $customer['verified'] ? 'Verified' : 'Not verified' }}</span></td>
              <td data-label="Registered">{{ $customer['registered'] }}</td>
              <td data-label="Orders">
                @if ($customer['orders'] > 0)
                  <a class="cell-num" href="{{ $customer['ordersUrl'] }}" aria-label="{{ $customer['orders'] }} {{ Str::plural('order', $customer['orders']) }} from {{ $customer['name'] }}">{{ $customer['orders'] }}</a>
                @else
                  0
                @endif
              </td>
              <td data-label="Total spent" class="col-num"><span class="cell-num">{{ $customer['spent'] }}</span></td>
              <td class="col-action"><div class="actions"><a href="{{ $customer['url'] }}" class="btn btn--sm btn--secondary" aria-label="View {{ $customer['name'] }}">View</a></div></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @include('backend.partials.pager', ['orders' => $customers, 'noun' => 'customer'])
</section>
@endsection
