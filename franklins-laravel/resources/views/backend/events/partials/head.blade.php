@include('backend.catalog.partials.head', [
  'title' => $event->store_event_title,
  'status' => $event->store_event_status->label(),
  'css' => $event->store_event_status->css(),
  'meta' => $event->dateLabel().', '.$event->timeLabel().($event->isOver() ? ' · Over' : ''),
  'view' => $event->store_event_status === App\Enums\StoreEventStatus::Draft ? null : route('events.show', $event->store_event_slug),
])
