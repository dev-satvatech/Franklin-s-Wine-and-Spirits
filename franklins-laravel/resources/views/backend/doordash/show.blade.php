{{-- One DoorDash delivery. $d: DoorDashListing::delivery(), $address: OrderAddress|null, $timeline, $logs: null without the permission. --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-doordash'], 'js' => ['admin-doordash']])

@section('title', 'DoorDash delivery of order #'.$d['order'])
@section('page_class', 'page--detail')

@section('content')
{{-- admin-doordash.js puts the new content in here after "Refresh status", without reloading the page. --}}
<div class="delivery-page" data-delivery-page>
  @include('backend.doordash.partials.delivery')
</div>
@endsection
