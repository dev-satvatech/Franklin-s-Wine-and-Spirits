@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-media'], 'js' => ['admin-settings', 'admin-media']])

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
@include('backend.partials.confirm-dialog')
@endsection
