{{-- The events as one month. $month: EventMonth, $events: those of the month that match the filters --}}
@include('backend.events.partials.tabs', ['tab' => 'calendar'])
@php($link = fn (string $to) => route('admin.events.index', ['view' => 'calendar', 'month' => $to] + Arr::except(request()->query(), ['page', 'suggest'])))
<div class="month-bar">
  <h2 class="card__title">{{ $month->label() }}</h2>
  <span class="month-bar__count">{{ $events->count() }} {{ Str::plural('event', $events->count()) }}</span>
  <span class="month-bar__buttons">
    <a class="btn btn--sm btn--secondary" href="{{ $link($month->previous()) }}">Previous<span class="sr-only"> month</span></a>
    <a class="btn btn--sm btn--secondary" href="{{ $link('') }}">This month</a>
    <a class="btn btn--sm btn--secondary" href="{{ $link($month->next()) }}">Next<span class="sr-only"> month</span></a>
  </span>
</div>
<table class="month">
  <caption class="sr-only">Events in {{ $month->label() }}</caption>
  <thead>
    <tr>@foreach ($month::WEEKDAYS as $day)<th scope="col"><span aria-hidden="true">{{ substr($day, 0, 3) }}</span><span class="sr-only">{{ $day }}</span></th>@endforeach</tr>
  </thead>
  <tbody>
    @foreach ($month->weeks($events) as $week)
      <tr>
        @foreach ($week as $day)
          <td @class(['month__day', 'is-other' => ! $day['inMonth'], 'is-today' => $day['today'], 'has-events' => $day['events'] !== []])>
            @if ($day['inMonth'])
              @can('events.create')
                <a class="month__add" href="{{ route('admin.events.create', ['date' => $day['date']->toDateString()]) }}" title="Add an event on this day"><span class="month__name">{{ $day['date']->format('l, ') }}</span><span class="month__number">{{ $day['date']->day }}</span><span class="sr-only">: add an event on {{ $day['date']->format('F j') }}</span></a>
              @else
                <span class="month__add"><span class="month__name">{{ $day['date']->format('l, ') }}</span><span class="month__number">{{ $day['date']->day }}</span></span>
              @endcan
              @foreach ($day['events'] as $event)
                <a class="month__event month__event--{{ $event->store_event_status->value }}" href="{{ route('admin.events.show', $event) }}">
                  <span class="month__time">{{ $event->startsLocal()->isSameDay($day['date']) ? $event->startsLocal()->format('g:i A') : 'Continues' }}</span>
                  <span>{{ $event->store_event_title }}</span>
                  <span class="{{ $event->isPublished() ? 'sr-only' : 'month__status' }}">{{ $event->store_event_status->label() }}</span>
                </a>
              @endforeach
            @endif
          </td>
        @endforeach
      </tr>
    @endforeach
  </tbody>
</table>
@if ($events->isEmpty())
  <p class="month__none">No events in {{ $month->label() }} match these filters.@can('events.create') Press a day to add one.@endcan</p>
@endif
