{{-- After a change of time, place or status: whether to email the guests. $event, $toTell: how many have not heard about it --}}
@can('events.guests')
@if ($toTell > 0)
  @php($template = \App\Mail\EventRsvpUpdated::templateFor($event))
  @php($emailOn = app(\App\Services\Emails\EmailTemplates::class)->enabled($template))
  <div class="callout event-tell">
    <x-backend.icon name="mail" style="width:18px;height:18px;flex:none" />
    <div>
      <p><strong>{{ $event->isCancelled() ? 'This event is cancelled.' : 'The time, place or status changed.' }}</strong> {{ $toTell }} {{ $toTell === 1 ? 'booking' : 'bookings' }} {{ $toTell === 1 ? 'has' : 'have' }} not been emailed about it.</p>
      <div class="event-tell__actions">
        @if ($emailOn)
        <form method="post" action="{{ route('admin.events.tell', $event) }}" data-event-tell>@csrf<button type="submit" class="btn btn--sm btn--primary">Email {{ $toTell === 1 ? 'the guest' : 'the guests' }}</button></form>
        @else
        <span>The email “{{ $template->label() }}” is switched off.</span>
        @endif
        <form method="post" action="{{ route('admin.events.dont-tell', $event) }}" data-event-form="That was not saved">@csrf<button type="submit" class="btn btn--sm btn--secondary">Don’t email</button></form>
      </div>
    </div>
  </div>
@endif
@endcan
