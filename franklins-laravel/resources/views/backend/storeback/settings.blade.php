{{-- Storeback, Setting. The cards are the partials of the Settings page and save to the admin.settings.* routes. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-media'], 'js' => ['admin-settings']])

@section('title', 'Setting')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Setting</h1>
    <p class="page-head__meta">How the store works behind the scenes. Changes apply as soon as you save them.</p>
  </div>
</div>

<div class="settings-grid">
  <div class="stack">
    @include('backend.settings.partials.groups')
  </div>

  {{-- admin-settings.js puts the new content in here after each button. --}}
  <div class="settings-side">
    <section class="card" aria-labelledby="media-title" data-panel>
      @include('backend.settings.partials.media')
    </section>
    <section class="card" aria-labelledby="cache-title" data-panel>
      @include('backend.settings.partials.cache')
    </section>
    <section class="card" aria-labelledby="logs-title" data-panel>
      @include('backend.settings.partials.logs')
    </section>
  </div>
</div>
@endsection
