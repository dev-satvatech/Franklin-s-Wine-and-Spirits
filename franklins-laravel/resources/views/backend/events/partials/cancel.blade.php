{{-- Cancelling an event, or publishing it again. Not for a draft, which is not on the website. $event --}}
@can('events.edit')
@if ($event->isPublished() || $event->isCancelled())
  @php($off = $event->isCancelled())
  <section class="card" id="cancel-card" aria-labelledby="cancel-title" tabindex="-1">
    <h2 class="card__title" id="cancel-title">{{ $off ? 'Cancelled event' : 'Cancel this event' }}</h2>
    <p class="settings-text">{{ $off ? 'Publishing it again keeps the bookings it has.' : 'It stays on the website, marked as cancelled, and takes no more bookings. You can publish it again later.' }}</p>
    <form method="post" action="{{ route($off ? 'admin.events.restore' : 'admin.events.cancel', $event) }}" data-event-form="{{ $off ? 'The event was not published' : 'The event was not cancelled' }}" data-focus="cancel-card">
      @csrf
      <button type="submit" class="btn {{ $off ? 'btn--secondary' : 'btn--danger-outline' }} btn--block">{{ $off ? 'Publish again' : 'Cancel event' }}</button>
    </form>
    @error('event')<p class="edit-field__error" role="alert">{{ $message }}</p>@enderror
  </section>
@endif
@endcan
