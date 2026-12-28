@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'quill/quill.snow.css', 'admin-catalog', 'admin-media'], 'js' => ['quill/quill.js', 'admin-editor', 'admin-settings', 'admin-media']])

@section('title', 'Settings')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Settings</h1>
    <p class="page-head__meta">Changes show on the website as soon as you save them.</p>
  </div>
</div>

<section class="card" aria-labelledby="site-images-title">
  <h2 class="card__title" id="site-images-title">Logo and placeholder</h2>
  <div class="image-slots">
    @foreach (array_filter($site::imageSlots(), fn ($slot) => $slot->name !== $site::STORE_IMAGE) as $slot)
      <x-backend.image-slot :owner="$site" :name="$slot->name" />
    @endforeach
  </div>
</section>
@include('backend.settings.partials.groups')
@can('storeback.integrations')
  {{-- admin-settings.js puts the new content in here after saving. --}}
  <section class="card" id="tracking-card" aria-labelledby="tracking-title" data-panel>
    @include('backend.settings.partials.tracking')
  </section>
@endcan
@include('backend.partials.confirm-dialog')
@endsection
