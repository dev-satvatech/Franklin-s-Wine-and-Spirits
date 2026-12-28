{{-- Who is coming, and adding someone by hand. $event, $rsvps, $rsvpOn --}}
@can('events.guests')
<section class="card" id="guests" aria-labelledby="guests-title" tabindex="-1">
  <div class="card__head">
    <h2 class="card__title" id="guests-title">Guests</h2>
    @can('events.export')
      @if ($rsvps->isNotEmpty())
        <a class="btn btn--sm btn--secondary" href="{{ route('admin.events.guests.export', $event) }}" title="Every booking of this event, also cancelled ones">
          <x-backend.icon name="download" class="icon" style="width:16px;height:16px" />
          Export CSV
        </a>
      @endif
    @endcan
  </div>
  <div data-part="places">@include('backend.events.partials.places')</div>
  {{-- admin-search.js suggests bookings while typing; admin-events.js shows it, and what Enter finds. Without JavaScript the whole list shows. --}}
  <form class="guest-search" method="get" action="{{ route('admin.events.show', $event) }}" autocomplete="off" data-guest-search data-suggest-url="{{ route('admin.events.guests.search', $event) }}" hidden>
    <div class="filters__search" data-live-search data-min-length="{{ App\Services\Events\GuestSearch::MIN_LENGTH }}">
      <x-backend.icon name="search" />
      <label for="guest-search" class="sr-only">Search guests</label>
      <input id="guest-search" name="q" type="search" maxlength="100" placeholder="Name, email or phone">
      @include('backend.partials.suggestions', ['id' => 'guest-suggestions', 'label' => 'Bookings found', 'where' => 'in this guest list'])
    </div>
    <span class="settings-hint" role="status" data-guest-found></span>
  </form>
  @if ($rsvps->isNotEmpty())
    <ul class="plain-list plain-list--rows guest-list">
      @foreach ($rsvps as $rsvp)
        <li id="booking-{{ $rsvp->getKey() }}" data-booking="{{ $rsvp->getKey() }}" tabindex="-1">
          <span class="cell-stack">
            <strong @class(['is-cancelled' => ! $rsvp->isConfirmed()])>{{ $rsvp->store_event_rsvp_name }}</strong>
            <small><a href="tel:{{ App\Services\Settings\StoreDetails::phoneHref($rsvp->store_event_rsvp_phone) }}">{{ $rsvp->store_event_rsvp_phone }}</a>@if ($rsvp->store_event_rsvp_email) · <a href="mailto:{{ $rsvp->store_event_rsvp_email }}">{{ $rsvp->store_event_rsvp_email }}</a>@endif</small>
          </span>
          <span class="guest-list__side">
            @if ($rsvp->isConfirmed())
              @php($wrong = (int) old('booking') === $rsvp->getKey() && $errors->has('guest_count'))
              <form method="post" action="{{ route('admin.events.rsvps.update', [$event, $rsvp]) }}" class="guest-count" data-event-form="The guest count was not saved" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="booking" value="{{ $rsvp->getKey() }}">
                <label for="guests-{{ $rsvp->getKey() }}">Guests<span class="sr-only"> of {{ $rsvp->store_event_rsvp_name }}</span></label>
                <input id="guests-{{ $rsvp->getKey() }}" name="guest_count" type="number" min="1" max="{{ App\Models\StoreEvent::MAX_SEATS }}" inputmode="numeric" value="{{ $wrong ? old('guest_count') : $rsvp->store_event_rsvp_guests }}" aria-describedby="guests-{{ $rsvp->getKey() }}-error" @if ($wrong) aria-invalid="true" @endif>
                <button type="submit" class="btn btn--sm btn--secondary">Save<span class="sr-only"> the guests of {{ $rsvp->store_event_rsvp_name }}</span></button>
              </form>
              <form method="post" action="{{ route('admin.events.rsvps.cancel', [$event, $rsvp]) }}" data-event-form="The booking was not cancelled">@csrf<button type="submit" class="btn btn--sm btn--danger-outline">Cancel<span class="sr-only"> the booking of {{ $rsvp->store_event_rsvp_name }}</span></button></form>
            @else
              <span class="chip">{{ $rsvp->store_event_rsvp_guests }} {{ Str::plural('guest', $rsvp->store_event_rsvp_guests) }}</span>
              <span class="status status--completed">Cancelled</span>
            @endif
          </span>
          @if ($rsvp->isConfirmed())<p class="edit-field__error guest-list__error" id="guests-{{ $rsvp->getKey() }}-error" role="alert" data-error="guest_count">{{ $wrong ? $errors->first('guest_count') : '' }}</p>@endif
        </li>
      @endforeach
    </ul>
    <p class="settings-hint">Changing the count or cancelling here sends no email, so let the guest know yourself. Cancelling gives the places back.</p>
  @endif
  @if ($event->isPublished() && ! $event->isOver())
    <details class="guest-add" @if ($errors->hasAny(['name', 'email', 'phone', 'guests', 'event'])) open @endif>
      <summary>Add a booking taken by phone or in the store</summary>
      <form method="post" action="{{ route('admin.events.rsvps.store', $event) }}" class="settings-form" data-event-form="The booking was not added" novalidate>
        @csrf
        <div class="settings-fields">
          <x-backend.field name="name" id="guest-name" label="Name" required maxlength="200" />
          <x-backend.field name="phone" id="guest-phone" label="Phone" type="tel" required />
          <x-backend.field name="email" id="guest-email" label="Email" optional type="email" maxlength="255" hint="With an address, the guest gets the confirmation email." />
          <x-backend.field name="guests" id="guest-count" label="Number of people" type="number" min="1" :max="App\Models\StoreEvent::MAX_SEATS" inputmode="numeric" required value="1" />
        </div>
        <p class="edit-field__error" role="alert" data-error="event">{{ $errors->first('event') }}</p>
        <div class="settings-form__actions"><button type="submit" class="btn btn--secondary">Add booking</button></div>
      </form>
    </details>
  @endif
</section>
@endcan
