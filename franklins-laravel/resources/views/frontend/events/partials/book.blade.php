{{-- The Book Event card: the form, the thank-you, or why there is no form. event-book.js gets it again after a booking.
     $event, $takesRsvps, $sent: name, guests, emailed and cancel (can the guest still cancel) of the booking just made, or null, $customer --}}
@php($left = $event->placesLeft())
@if (! $sent && ! $takesRsvps && $errors->has('event'))
  <p class="event-note" id="rsvp" role="alert">{{ $errors->first('event') }}</p>
@endif
@if ($sent || $takesRsvps)
  <section class="panel event-rsvp" id="rsvp" aria-labelledby="rsvp-title" tabindex="-1">
    @if ($sent)
      <h2 class="party-card__title" id="rsvp-title">You’re on the list</h2>
      <p role="status">Thanks, {{ $sent['name'] }}! We’ve saved {{ $sent['guests'] }} {{ Str::plural('place', $sent['guests']) }} for you. {{ $sent['emailed'] ? ($sent['cancel'] ? 'The details are in your email, with a link to cancel if you can’t make it.' : 'The details are in your email. Call the store if you can’t make it.') : 'We couldn’t send the confirmation email, but your booking is saved. Call the store if you need to change it.' }}</p>
    @elseif ($left === 0)
      <h2 class="party-card__title" id="rsvp-title">Fully booked</h2>
      <p>All places are taken. Call us at <a href="tel:{{ $store['phone_href'] }}" class="nowrap">{{ $store['phone'] }}</a> if you have a question.</p>
    @else
      <h2 class="party-card__title" id="rsvp-title">Book Event</h2>
      <p class="event-rsvp__intro">{{ $left === null ? '' : $left.' '.Str::plural('place', $left).' left. ' }}You don’t need an account{{ $event->store_event_price > 0 ? ', and you pay at the store' : '' }}.</p>
      <div class="error-summary" role="alert" tabindex="-1" data-book-errors @if ($errors->isEmpty()) hidden @endif>
        <h3 class="error-summary__title">Please check these details</h3>
        <ul class="error-summary__list" role="list">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
      </div>
      <form class="event-rsvp__form" data-book-form action="{{ route('events.rsvp', $event->store_event_slug) }}" method="post">
        @csrf
        {{-- Spam trap: hidden from people. EventRsvpRequest drops anything that fills it in. --}}
        <div class="hp" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
        <x-frontend.field name="name" label="Your name" autocomplete="name" maxlength="200" required :value="$customer?->fullName()" />
        <x-frontend.field name="email" label="Email" type="email" autocomplete="email" maxlength="255" required :value="$customer?->email" />
        <x-frontend.field name="phone" label="Phone" type="tel" autocomplete="tel" required :value="$customer?->user_phone" hint="So we can call you if something changes." />
        <x-frontend.field name="guests" label="How many people, with you?" type="number" inputmode="numeric" min="1" :max="$event->largestGroup()" required value="1" />
        <label class="check">
          <input type="checkbox" id="age-confirm" name="age_confirm" value="1" required @checked(old('age_confirm'))>
          <span>Everyone coming is 21 or older.</span>
        </label>
        <button class="btn btn--primary btn--block" type="submit">Book Event</button>
      </form>
    @endif
  </section>
@endif
