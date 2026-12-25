{{-- Cancelling an RSVP, from the link in the email. $rsvp, $event, $action: this signed address, $canCancel,
     $until: when guests can't cancel any more, or null when they never can --}}
@extends('frontend.layouts.app')

@section('title', "Cancel your booking | Franklin's Wine and Spirits")

@push('meta')
  <meta name="robots" content="noindex, nofollow">
  <meta name="referrer" content="same-origin">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/events.css') }}?v={{ filemtime(public_path('assets/css/events.css')) }}">
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <h1 class="page-title event-cancel__title">{{ $rsvp->isConfirmed() ? 'Cancel your booking' : 'Your booking is cancelled' }}</h1>
  </div>
  <div class="container">
    <div class="panel event-cancel">
      <p><strong>{{ $event->store_event_title }}</strong><br>{{ $event->dateLabel() }}, {{ $event->timeLabel() }}<br>{{ $rsvp->store_event_rsvp_guests }} {{ Str::plural('guest', $rsvp->store_event_rsvp_guests) }}</p>
      @if (! $rsvp->isConfirmed())
        <p role="status">Thanks for letting us know. Your places are free for someone else now.</p>
      @elseif ($event->hasStarted())
        <p>This event has started or is over, so there is nothing to cancel.</p>
      @elseif (! $canCancel)
        <p>{{ $until === null ? 'Bookings can’t be cancelled online.' : 'This booking could be cancelled online until '.$until->format('D, M j, g:i A').'.' }} If you can’t make it, call us at <a href="tel:{{ $store['phone_href'] }}" class="nowrap">{{ $store['phone'] }}</a>.</p>
      @else
        <p>You can cancel until {{ $until->format('D, M j, g:i A') }}.</p>
        <form method="post" action="{{ $action }}">
          @csrf
          <button class="btn btn--primary" type="submit">Yes, cancel my booking</button>
        </form>
      @endif
      <p><a href="{{ route('events') }}">See all events</a></p>
    </div>
  </div>
</main>
@endsection
