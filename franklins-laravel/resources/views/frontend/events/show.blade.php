{{-- One event (/events/{slug}). $event, $takesRsvps, $sent: who just booked, or null, $customer: signed in, or null --}}
@use('App\Models\StoreEvent')
@use('App\Support\RichText')
@extends('frontend.layouts.app')

@php
  $metaTitle = $event->store_event_title." | Franklin's Wine and Spirits";
  $metaDescription = Str::limit($event->store_event_summary ?? (RichText::plain($event->store_event_description) ?: $event->store_event_title.', '.$event->dateLabel()), 155);
  $url = route('events.show', $event->store_event_slug);
  $image = $event->imageUrlFor('image', ['large', 'card']);
  $share = $event->imageUrlFor('image', ['share', 'large']);
  $price = $event->priceLabel();
  $schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Event',
    'name' => $event->store_event_title,
    'description' => $metaDescription,
    'startDate' => $event->startsLocal()->toIso8601String(),
    'endDate' => $event->endsLocal()?->toIso8601String(),
    'eventStatus' => 'https://schema.org/'.($event->isCancelled() ? 'EventCancelled' : 'EventScheduled'),
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'location' => ['@type' => 'Place', 'name' => $event->store_event_location ?? $store['name'], 'address' => $event->store_event_location ?? $store['address']],
    'image' => $share,
    'url' => $url,
    'organizer' => ['@type' => 'Organization', 'name' => $store['name'], 'url' => route('home')],
    'offers' => $price === null ? null : ['@type' => 'Offer', 'price' => $event->store_event_price, 'priceCurrency' => 'USD', 'url' => $url],
  ]);
@endphp

@section('title', $metaTitle)

@push('meta')
  <meta name="description" content="{{ $metaDescription }}">
  <link rel="canonical" href="{{ $url }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ $url }}">
  @if ($share)<meta property="og:image" content="{{ $share }}">@endif
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/events.css') }}?v={{ filemtime(public_path('assets/css/events.css')) }}">
@endpush

@if ($takesRsvps)
  @push('scripts')
    <script src="{{ asset('assets/js/event-book.js') }}?v={{ filemtime(public_path('assets/js/event-book.js')) }}" defer></script>
  @endpush
@endif

@push('structured-data')
  <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        <li><a href="{{ route('events') }}">Tastings &amp; Events</a></li>
        <li><span aria-current="page">{{ $event->store_event_title }}</span></li>
      </ol>
    </nav>
  </div>

  <div class="container event-page">
    <div class="event-page__main">
      <p class="event-card__labels"><span class="event-label">{{ $event->store_event_type->label() }}</span></p>
      <h1 class="page-title">{{ $event->store_event_title }}</h1>
      @if ($event->isCancelled())
        <p class="event-note event-note--cancelled"><strong>This event is cancelled.</strong> <a href="{{ route('events') }}">See other events</a></p>
      @elseif ($event->isOver())
        <p class="event-note"><strong>This event is over.</strong> <a href="{{ route('events') }}">See what is coming up</a></p>
      @endif
      @if ($event->store_event_summary)<p class="lead">{{ $event->store_event_summary }}</p>@endif
      @if ($image)<img class="event-page__image" src="{{ $image }}" alt="{{ $event->getFirstMedia('image')?->alt() }}">@endif
      @if ($event->store_event_description)
        <div class="event-page__text">{!! RichText::html($event->store_event_description) !!}</div>
      @endif
    </div>

    <aside class="event-page__side" aria-label="Details">
      <section class="panel event-facts" aria-labelledby="facts-title">
        <h2 class="party-card__title" id="facts-title">Details</h2>
        <dl>
          <div><dt>Date</dt><dd><time datetime="{{ $event->startsLocal()->toIso8601String() }}">{{ $event->dateLabel() }}</time></dd></div>
          <div><dt>Time</dt><dd>{{ $event->timeLabel() }}</dd></div>
          <div><dt>Where</dt><dd>{{ $event->place() }}</dd></div>
          @if ($price)<div><dt>Price</dt><dd>{{ $price }}@if ($event->store_event_price > 0)<small>Pay at the store</small>@endif</dd></div>@endif
        </dl>
      </section>
    </aside>

    <div class="event-page__book" data-book-area>
      @include('frontend.events.partials.book')
    </div>
  </div>
</main>
@endsection
