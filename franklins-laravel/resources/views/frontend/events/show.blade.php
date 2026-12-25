{{-- One event (/events/{slug}). $event, $takesRsvps, $customer: signed in, or null --}}
@use('App\Models\StoreEvent')
@use('App\Support\RichText')
@extends('frontend.layouts.app')

@php
  $metaTitle = $event->store_event_title." | Franklin's Wine and Spirits";
  $metaDescription = Str::limit($event->store_event_summary ?? (RichText::plain($event->store_event_description) ?: $event->store_event_title.', '.$event->dateLabel()), 155);
  $url = route('events.show', $event->store_event_slug);
  $image = $event->imageUrlFor('image', ['large', 'card']);
  $share = $event->imageUrlFor('image', ['share', 'large']);
  $sent = session('rsvp_sent');
  $left = $event->placesLeft();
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

    <div class="event-page__book">
      @if (! $sent && ! $takesRsvps && $errors->has('event'))
        <p class="event-note" id="rsvp" role="alert">{{ $errors->first('event') }}</p>
      @endif
      @if ($sent || $takesRsvps)
        <section class="panel event-rsvp" id="rsvp" aria-labelledby="rsvp-title" tabindex="-1">
          @if ($sent)
            <h2 class="party-card__title" id="rsvp-title">You’re on the list</h2>
            <p role="status">Thanks, {{ $sent['name'] }}! We’ve saved {{ $sent['guests'] }} {{ Str::plural('place', $sent['guests']) }} for you. {{ $sent['emailed'] ? 'The details are in your email, with a link to cancel if you can’t make it.' : 'We couldn’t send the confirmation email, but your booking is saved. Call the store if you need to change it.' }}</p>
          @elseif ($left === 0)
            <h2 class="party-card__title" id="rsvp-title">Fully booked</h2>
            <p>All places are taken. Call us at <a href="tel:{{ $store['phone_href'] }}" class="nowrap">{{ $store['phone'] }}</a> if you have a question.</p>
          @else
            <h2 class="party-card__title" id="rsvp-title">Book Event</h2>
            <p class="event-rsvp__intro">{{ $left === null ? '' : $left.' '.Str::plural('place', $left).' left. ' }}You don’t need an account{{ $event->store_event_price > 0 ? ', and you pay at the store' : '' }}.</p>
            @if ($errors->any())
              <div class="error-summary" role="alert">
                <h3 class="error-summary__title">Please check these details</h3>
                <ul class="error-summary__list" role="list">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
              </div>
            @endif
            <form class="event-rsvp__form" data-book-form action="{{ route('events.rsvp', $event->store_event_slug) }}" method="post">
              @csrf
              {{-- Spam trap: hidden from people. EventRsvpRequest drops anything that fills it in. --}}
              <div class="hp" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
              <x-frontend.field name="name" label="Your name" autocomplete="name" maxlength="200" required :value="$customer?->fullName()" />
              <x-frontend.field name="email" label="Email" type="email" autocomplete="email" maxlength="255" required :value="$customer?->email" />
              <x-frontend.field name="phone" label="Phone" type="tel" autocomplete="tel" required :value="$customer?->user_phone" hint="So we can call you if something changes." />
              <x-frontend.field name="guests" label="How many people, with you?" type="number" inputmode="numeric" min="1" :max="$event->largestGroup()" required value="1" />
              <label class="check">
                <input type="checkbox" name="age_confirm" value="1" required @checked(old('age_confirm'))>
                <span>Everyone coming is 21 or older.</span>
              </label>
              <button class="btn btn--primary btn--block" type="submit">Book Event</button>
            </form>
          @endif
        </section>
      @endif
    </div>
  </div>
</main>
@endsection
