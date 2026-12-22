@extends('backend.layouts.app', ['css' => ['admin-order'], 'js' => ['admin-order']])

@section('title', 'Order #'.$o['number'])
@section('page_class', 'page--detail')

@section('content')
{{-- admin-order.js puts the new content in here after "Save changes", without reloading the page. --}}
<div class="order-page" data-order-page>
  @include('backend.orders.partials.detail')
</div>
<div class="toast-stack" data-toasts aria-live="polite"></div>
@endsection
