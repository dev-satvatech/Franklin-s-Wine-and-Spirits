{{-- Tastings & events (/events). $filters: EventFilters, $events: a page of events, or those of the month in the calendar, $settings: EventSettings --}}
@use('App\Enums\StoreEventType')
@use('App\Services\Events\EventFilters')
@extends('frontend.layouts.app')

@php
  $metaTitle = "Tastings & Events | Franklin's Wine and Spirits";
  $metaDescription = "Upcoming tastings and events at Franklin's Wine and Spirits in Lebanon, TN.";
@endphp

@section('title', $metaTitle)

@push('meta')
  <meta name="description" content="{{ $metaDescription }}">
  <link rel="canonical" href="{{ route('events') }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ route('events') }}">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/events.css') }}?v={{ filemtime(public_path('assets/css/events.css')) }}">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/events.js') }}?v={{ filemtime(public_path('assets/js/events.js')) }}" defer></script>
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        <li><span aria-current="page">Tastings &amp; Events</span></li>
      </ol>
    </nav>
    <h1 class="page-title">Tastings &amp; Events</h1>
    <p class="lead">{{ $settings->intro() }}</p>
  </div>

  <div class="container events-page">
    {{-- A plain GET form. events.js applies a choice at once; the dates wait for the button. --}}
    <form class="event-filters panel" method="get" action="{{ route('events') }}" aria-label="Filter events" data-event-filters>
      <input type="hidden" name="view" value="{{ $filters->calendar ? 'calendar' : '' }}">
      <input type="hidden" name="month" value="{{ $filters->calendar ? $filters->month->key() : '' }}">
      <fieldset class="chips-field">
        <legend class="field-wrap__label">Type</legend>
        <div class="chips-field__list">
          @foreach (StoreEventType::options() as $value => $label)
            <label class="check-chip"><input type="checkbox" name="type[]" value="{{ $value }}" @checked(in_array($value, $filters->types, true))><span>{{ $label }}</span></label>
          @endforeach
        </div>
      </fieldset>
      <div class="field-wrap" data-list-only @if ($filters->calendar) hidden @endif>
        <label class="field-wrap__label" for="event-when">When</label>
        <span class="select">
          <select id="event-when" name="when">
            @foreach (EventFilters::WHEN as $value => $label)<option value="{{ $value }}" @selected($value === $filters->when)>{{ $label }}</option>@endforeach
          </select>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
        </span>
      </div>
      <div class="field-wrap">
        <label class="field-wrap__label" for="event-price">Price</label>
        <span class="select">
          <select id="event-price" name="price">
            @foreach (EventFilters::PRICE as $value => $label)<option value="{{ $value }}" @selected($value === $filters->price)>{{ $label }}</option>@endforeach
          </select>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
        </span>
      </div>
      @if ($settings->rsvpEnabled())
        <fieldset class="chips-field">
          <legend class="field-wrap__label">Booking</legend>
          <div class="chips-field__list">
            <label class="check-chip"><input type="checkbox" name="rsvp" value="open" @checked($filters->rsvp)><span>Open for booking</span></label>
          </div>
        </fieldset>
      @endif
      <div class="event-filters__dates" data-custom-dates data-list-only @if ($filters->calendar || $filters->when !== 'custom') data-off @endif>
        <div class="field-wrap"><label class="field-wrap__label" for="event-from">From</label><input class="field" id="event-from" name="from" type="date" value="{{ $filters->from }}"></div>
        <div class="field-wrap"><label class="field-wrap__label" for="event-to">To</label><input class="field" id="event-to" name="to" type="date" value="{{ $filters->to }}"></div>
      </div>
      <button class="btn btn--outline event-filters__apply" type="submit">Show events</button>
    </form>

    <div data-event-results tabindex="-1">
      <div class="event-bar">
        <nav class="event-views" aria-label="View">
          <a href="{{ $filters->url(['view' => '', 'month' => '']) }}" @if (! $filters->calendar) aria-current="page" @endif>List</a>
          <a href="{{ $filters->url(['view' => 'calendar']) }}" @if ($filters->calendar) aria-current="page" @endif>Calendar</a>
        </nav>
        <p class="event-bar__count" data-event-count>{{ $filters->calendar ? $events->count() : $events->total() }} {{ Str::plural('event', $filters->calendar ? $events->count() : $events->total()) }}{{ $filters->calendar ? ' in '.$filters->month->label() : '' }}</p>
        @if ($filters->any())
          <a class="event-bar__clear" href="{{ route('events', $filters->calendar ? ['view' => 'calendar', 'month' => $filters->month->key()] : []) }}">Clear filters</a>
        @endif
      </div>
      @include($filters->calendar ? 'frontend.events.partials.calendar' : 'frontend.events.partials.list')
    </div>
  </div>
</main>
@endsection
