@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings'], 'js' => ['admin-settings']])

@section('title', 'Hours & delivery')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Hours &amp; delivery</h1>
    <p class="page-head__meta">When the store is open and delivers. Changes show on the website and at checkout as soon as you save them.</p>
  </div>
</div>

@include('backend.settings.partials.groups')
@endsection
