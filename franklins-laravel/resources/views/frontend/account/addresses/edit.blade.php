{{-- The address form as its own page (used without JavaScript, or when the link is opened in a new tab). --}}
@extends('frontend.account.layout')

@section('title', $title.' | Franklin\'s Wine and Spirits')

@section('account')
  <h1 class="page-title">{{ $title }}</h1>
  <div class="panel account-card">
    @include('frontend.account.addresses.form')
  </div>
@endsection

@php($current = 'addresses')
