{{-- $event, $rsvpOn: the switch for all events --}}
@php($booked = $event->bookedGuests())
<p class="settings-text"><strong>{{ $booked }}{{ $event->store_event_capacity === null ? '' : ' of '.$event->store_event_capacity }}</strong> {{ $event->store_event_capacity === null ? Str::plural('guest', $booked).', no limit' : 'places taken' }}.
  @if (! $event->store_event_rsvp_enabled) Booking is off for this event.
  @elseif (! $rsvpOn) Booking is switched off for the whole website in the Settings tab.
  @elseif ($event->placesLeft() === 0) Fully booked.
  @endif</p>
