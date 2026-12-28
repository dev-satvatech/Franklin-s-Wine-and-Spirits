@use('App\Services\Admin\UserFilters')
@extends('backend.layouts.app', ['css' => ['admin-roles'], 'js' => ['admin-list', 'admin-customers']])

@section('title', 'Users')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Users</h1>
    <p class="page-head__meta">Everyone with a role in the store. Customers are on the Customers page.</p>
  </div>
</div>

<section class="card card--table" aria-label="Users list">
  {{-- A plain GET form. admin-customers.js applies it without reloading: when a choice changes, or on Enter. --}}
  <form class="filters" method="get" autocomplete="off" action="{{ route('admin.users.index') }}" data-customer-filters>
    <div class="filters__search" data-live-search>
      <x-backend.icon name="search" />
      <label for="user-search" class="sr-only">Search users</label>
      <input id="user-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="Name, email or phone">
      @include('backend.partials.suggestions', ['id' => 'user-suggestions', 'label' => 'Users found'])
    </div>
    @foreach (['role' => ['Role', $filters->roles], 'status' => ['Account status', UserFilters::STATUSES]] as $name => [$label, $options])
      <label class="select">
        <span class="sr-only">{{ $label }}</span>
        <select name="{{ $name }}">
          @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected($value === $filters->$name)>{{ $text }}</option>
          @endforeach
        </select>
      </label>
    @endforeach
    <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
  </form>

  <div data-customer-list>
    @include('backend.users.partials.list')
  </div>
</section>
@endsection
