@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings'], 'js' => ['admin-settings']])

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
  <section class="card settings-cache" aria-labelledby="cache-title" data-cache>
    @include('backend.settings.partials.cache')
  </section>

  <div class="stack">
    @include('backend.settings.partials.groups')
  </div>
</div>
@endsection
