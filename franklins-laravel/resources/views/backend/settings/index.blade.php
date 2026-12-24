@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-media'], 'js' => ['admin-sms-balance', 'admin-settings', 'admin-media']])

@section('title', 'Settings')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Settings</h1>
    <p class="page-head__meta">Changes show on the website as soon as you save them.</p>
  </div>
</div>

<div class="settings-grid">
  {{-- admin-settings.js puts the new content in here after each button. --}}
  <div class="settings-side">
    <section class="card" aria-labelledby="cache-title" data-panel>
      @include('backend.settings.partials.cache')
    </section>
    <section class="card" aria-labelledby="logs-title" data-panel>
      @include('backend.settings.partials.logs')
    </section>
    <section class="card" aria-labelledby="media-title" data-panel>
      @include('backend.settings.partials.media')
    </section>
  </div>

  <div class="stack">
    <section class="card" aria-labelledby="site-images-title">
      <h2 class="card__title" id="site-images-title">Logo and placeholder</h2>
      <div class="image-slots">
        @foreach (array_filter($site::imageSlots(), fn ($slot) => $slot->name !== $site::STORE_IMAGE) as $slot)
          <x-backend.image-slot :owner="$site" :name="$slot->name" />
        @endforeach
      </div>
    </section>
    <section class="card" id="sms-provider-card" aria-labelledby="sms-title" data-panel>
      @include('backend.settings.partials.sms')
    </section>
    @include('backend.settings.partials.groups')
  </div>
</div>
@include('backend.partials.confirm-dialog')
@endsection
