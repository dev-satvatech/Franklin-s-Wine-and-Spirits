{{-- One month. On phones the days only show how many events they have, and the list under the month has their names. $events, $filters --}}
@php($month = $filters->month)
<div class="cal-bar">
  <a class="btn btn--outline btn--compact" href="{{ $filters->url(['month' => $month->previous()]) }}" rel="prev"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Previous<span class="visually-hidden"> month</span></span></a>
  <h2 class="cal-bar__title">{{ $month->label() }}</h2>
  <a class="btn btn--outline btn--compact cal-bar__next" href="{{ $filters->url(['month' => $month->next()]) }}" rel="next"><span>Next<span class="visually-hidden"> month</span></span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-right"></use></svg></a>
</div>
<table class="cal">
  <caption class="visually-hidden">Events in {{ $month->label() }}</caption>
  <thead>
    <tr>@foreach ($month::WEEKDAYS as $day)<th scope="col"><span aria-hidden="true">{{ substr($day, 0, 3) }}</span><span class="visually-hidden">{{ $day }}</span></th>@endforeach</tr>
  </thead>
  <tbody>
    @foreach ($month->weeks($events) as $week)
      <tr>
        @foreach ($week as $day)
          @php($count = count($day['events']))
          <td @class(['cal__day', 'is-other' => ! $day['inMonth'], 'is-today' => $day['today']])>
            @if ($day['inMonth'])
              <span class="cal__number"><span class="visually-hidden">{{ $day['today'] ? 'Today, ' : '' }}</span>{{ $day['date']->day }}</span>
              @if ($count > 0)
                <a class="cal__jump" href="#day-{{ $day['date']->toDateString() }}"><span aria-hidden="true">{{ $day['date']->day }}</span><span class="visually-hidden">{{ $day['date']->format('F j') }}: {{ $count }} {{ Str::plural('event', $count) }}</span></a>
                <ul class="cal__events" role="list">
                  @foreach ($day['events'] as $event)
                    <li><a @class(['cal__event', 'is-cancelled' => $event->isCancelled()]) href="{{ route('events.show', $event->store_event_slug) }}">
                      <span class="cal__time">{{ $event->startsLocal()->isSameDay($day['date']) ? $event->startsLocal()->format('g:i A') : 'Continues' }}</span>
                      <span>{{ $event->store_event_title }}</span>
                      @if ($event->isCancelled())<span class="cal__time">Cancelled</span>@endif
                    </a></li>
                  @endforeach
                </ul>
              @endif
            @endif
          </td>
        @endforeach
      </tr>
    @endforeach
  </tbody>
</table>
<div class="cal-days">
  @foreach ($month->byDay($events) as $date => $day)
    <section id="day-{{ $date }}" tabindex="-1">
      <h3>{{ \Carbon\CarbonImmutable::parse($date)->format('l, F j') }}</h3>
      <ul class="event-list" role="list">
        @foreach ($day as $event)
          <li><a class="event" href="{{ route('events.show', $event->store_event_slug) }}"><span class="event__body">
            <span class="event__name">{{ $event->store_event_title }}</span>
            <span class="event__time">{{ collect([$event->isCancelled() ? 'Cancelled' : null, $event->timeLabel(), $event->priceLabel()])->filter()->implode(' · ') }}</span>
          </span></a></li>
        @endforeach
      </ul>
    </section>
  @endforeach
</div>
@if ($events->isEmpty())
  <p class="cal-none">{{ $filters->any() ? 'No events match these filters in '.$month->label().'.' : 'Nothing is planned in '.$month->label().'.' }}</p>
@endif
