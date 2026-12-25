{{-- Who is coming, and adding someone by hand. $event, $rsvps, $rsvpOn --}}
<section class="card" id="guests" aria-labelledby="guests-title">
  <h2 class="card__title" id="guests-title">Guests</h2>
  <div data-part="places">@include('backend.events.partials.places')</div>
  @if ($rsvps->isNotEmpty())
    <ul class="plain-list plain-list--rows guest-list">
      @foreach ($rsvps as $rsvp)
        <li>
          <span class="cell-stack">
            <strong @class(['is-cancelled' => ! $rsvp->isConfirmed()])>{{ $rsvp->store_event_rsvp_name }}</strong>
            <small><a href="tel:{{ App\Services\Settings\StoreDetails::phoneHref($rsvp->store_event_rsvp_phone) }}">{{ $rsvp->store_event_rsvp_phone }}</a>@if ($rsvp->store_event_rsvp_email) · <a href="mailto:{{ $rsvp->store_event_rsvp_email }}">{{ $rsvp->store_event_rsvp_email }}</a>@endif</small>
          </span>
          <span class="guest-list__side">
            <span class="chip">{{ $rsvp->store_event_rsvp_guests }} {{ Str::plural('guest', $rsvp->store_event_rsvp_guests) }}</span>
            @if ($rsvp->isConfirmed())
              <form method="post" action="{{ route('admin.events.rsvps.cancel', [$event, $rsvp]) }}">@csrf<button type="submit" class="btn btn--sm btn--danger-outline">Cancel<span class="sr-only"> the RSVP of {{ $rsvp->store_event_rsvp_name }}</span></button></form>
            @else
              <span class="status status--completed">Cancelled</span>
            @endif
          </span>
        </li>
      @endforeach
    </ul>
    <p class="settings-hint">Cancelling here gives the places back and sends no email, so let the guest know yourself.</p>
  @endif
  @if ($event->isPublished() && ! $event->isOver())
    <details class="guest-add" @if ($errors->hasAny(['name', 'email', 'phone', 'guests', 'event'])) open @endif>
      <summary>Add an RSVP taken by phone or in the store</summary>
      <form method="post" action="{{ route('admin.events.rsvps.store', $event) }}" class="settings-form" novalidate>
        @csrf
        <div class="settings-fields">
          <x-backend.field name="name" id="guest-name" label="Name" required maxlength="200" />
          <x-backend.field name="phone" id="guest-phone" label="Phone" type="tel" required />
          <x-backend.field name="email" id="guest-email" label="Email" optional type="email" maxlength="255" hint="With an address, the guest gets the confirmation email." />
          <x-backend.field name="guests" id="guest-count" label="Number of people" type="number" min="1" max="100" inputmode="numeric" required value="1" />
        </div>
        @error('event')<p class="edit-field__error" role="alert">{{ $message }}</p>@enderror
        <div class="settings-form__actions"><button type="submit" class="btn btn--secondary">Add RSVP</button></div>
      </form>
    </details>
  @endif
</section>
