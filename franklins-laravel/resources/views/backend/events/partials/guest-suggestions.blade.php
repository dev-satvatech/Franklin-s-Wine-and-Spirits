{{-- Bookings under the search box of the Guests card while typing. Nothing in it means nothing was found. $rsvps, $event, $search --}}
@foreach ($rsvps as $rsvp)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" data-guest-pick="{{ $rsvp->getKey() }}" href="{{ route('admin.events.show', $event) }}#booking-{{ $rsvp->getKey() }}">
    <span class="live-search__text"><strong>{{ $rsvp->store_event_rsvp_name }}</strong><small>{{ $rsvp->store_event_rsvp_phone }}@if ($rsvp->store_event_rsvp_email) · {{ $rsvp->store_event_rsvp_email }}@endif</small></span>
    @if ($rsvp->isConfirmed())<span class="chip">{{ $rsvp->store_event_rsvp_guests }} {{ Str::plural('guest', $rsvp->store_event_rsvp_guests) }}</span>@else<span class="status status--completed">Cancelled</span>@endif
  </a>
@endforeach
@if ($rsvps->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" data-search-all href="{{ route('admin.events.show', $event) }}#guests">Show all results for “{{ $search }}”</a>
@endif
