{{-- The status in the event's form: a switch between draft and published. A cancelled event has its own button, in the Cancel card. $event --}}
@if ($event->isCancelled())
  <div class="edit-field">
    <span class="edit-field__caption">Status</span>
    <span class="event-status"><span class="status status--{{ $event->store_event_status->css() }}">Cancelled</span></span>
    <span class="settings-hint">It stays on the website, marked as cancelled. You can publish it again under “Cancelled event”.</span>
  </div>
@else
  <x-backend.status-switch name="store_event_status" on="published" off="draft" yes="Published" no="Draft" :value="$event->store_event_status->value" hint="A draft is hidden from the website." />
@endif
