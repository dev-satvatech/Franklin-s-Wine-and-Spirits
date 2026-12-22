@use('App\Services\Admin\CustomerFilters')
@extends('backend.layouts.app', ['js' => ['admin-list', 'admin-customers']])

@section('title', 'Customers')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Customers</h1>
    <p class="page-head__meta">Everyone with an account, including accounts made at guest checkout.</p>
  </div>
</div>

<section class="card card--table" aria-label="Customers list">
  {{-- A plain GET form. admin-customers.js applies it without reloading: when the status changes, or on Enter. --}}
  <form class="filters" method="get" autocomplete="off" action="{{ route('admin.customers.index') }}" data-customer-filters>
    <div class="filters__search" data-live-search>
      <x-backend.icon name="search" />
      <label for="customer-search" class="sr-only">Search customers</label>
      <input id="customer-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="Name, email or phone">
      @include('backend.partials.suggestions', ['id' => 'customer-suggestions', 'label' => 'Customers found'])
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

  <div data-customer-list>
    @include('backend.customers.partials.list')
  </div>
</section>
@endsection
