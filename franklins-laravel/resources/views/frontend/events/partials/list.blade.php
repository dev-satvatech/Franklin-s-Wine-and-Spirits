{{-- $events: a page of upcoming events, $filters, $settings --}}
@if ($events->isEmpty())
  <div class="event-empty panel">
    <p><strong>{{ $filters->any() ? 'No events match these filters.' : 'Nothing is planned right now.' }}</strong></p>
    <p>{{ $filters->any() ? 'Try another date or type.' : 'Check back soon, or call the store to ask what is coming up.' }}</p>
  </div>
@else
  <ul class="event-cards" role="list">
    @foreach ($events as $event)
      @php($image = $event->imageUrlFor('image', ['card', 'large']))
      <li @class(['event-card', 'is-cancelled' => $event->isCancelled()])>
        <p class="event-card__date"><span>{{ $event->startsLocal()->format('D') }}</span><strong>{{ $event->startsLocal()->format('j') }}</strong><span>{{ $event->startsLocal()->format('M Y') }}</span></p>
        <div class="event-card__body">
          <p class="event-card__labels"><span class="event-label">{{ $event->store_event_type->label() }}</span>@if ($event->isCancelled())<span class="event-label event-label--cancelled">Cancelled</span>@endif</p>
          <h2 class="event-card__title"><a href="{{ route('events.show', $event->store_event_slug) }}">{{ $event->store_event_title }}</a></h2>
          <p class="event-card__facts">{{ collect([$event->timeLabel(), $event->store_event_location, $event->priceLabel()])->filter()->implode(' · ') }}</p>
          @if ($event->store_event_summary)<p>{{ $event->store_event_summary }}</p>@endif
          @if ($settings->rsvpEnabled() && $event->store_event_rsvp_enabled && $event->isPublished() && ! $event->hasStarted())
            <p class="event-card__rsvp">{{ match (true) { $event->placesLeft() === null => 'RSVP open', $event->placesLeft() === 0 => 'Fully booked', default => 'RSVP open, '.$event->placesLeft().' '.Str::plural('place', $event->placesLeft()).' left' } }}</p>
          @endif
        </div>
        @if ($image)<img class="event-card__image" src="{{ $image }}" alt="" loading="lazy">@endif
      </li>
    @endforeach
  </ul>
  @include('frontend.shop.pagination', ['paginator' => $events, 'link' => fn (int $page) => $filters->url($page > 1 ? ['page' => $page] : [])])
@endif
