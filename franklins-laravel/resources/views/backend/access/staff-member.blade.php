{{-- One account's roles. $person, and what partials/roles-form needs --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-catalog']])

@section('title', $person->fullName())
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.staff.index'), 'label' => 'Back to staff'])
<div class="detail-head" data-part="head">
  @include('backend.access.partials.staff-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="roles-title">
    <h2 class="card__title" id="roles-title">Roles</h2>
    @include('backend.access.partials.roles-form')
  </section>

  <div class="stack">
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">Account</h2>
      <dl class="kv kv--rows">
        <div><dt>Email address</dt><dd>{{ $person->hasVerifiedEmail() ? 'Confirmed' : 'Not confirmed' }}</dd></div>
        <div><dt>Account made</dt><dd>{{ app(\App\Services\Admin\OrderText::class)->local($person->created_at)->format('M j, Y') }}</dd></div>
      </dl>
      <p class="settings-text">With several roles, someone may do what any of them allows. Without a role that opens the Admin Panel they are signed out of it on their next click, and keep their customer account.</p>
    </section>
  </div>
</div>
@endsection
