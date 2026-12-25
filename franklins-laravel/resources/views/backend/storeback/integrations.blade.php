{{-- Storeback, Third-Party Integrations: one card per outside service. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings'], 'js' => ['admin-sms-balance', 'admin-settings']])

@section('title', 'Third-Party Integrations')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Third-Party Integrations</h1>
    <p class="page-head__meta">Accounts with outside services that the store uses.</p>
  </div>
</div>

{{-- admin-settings.js puts the new content in here after saving. --}}
<section class="card" id="sms-provider-card" aria-labelledby="sms-title" data-panel>
  @include('backend.settings.partials.sms')
</section>
@endsection
