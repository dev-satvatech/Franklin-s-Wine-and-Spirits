{{-- What happened with the order, newest first. Sent again on its own when a note is added. --}}
<ol class="timeline">
  @foreach ($o['activity'] as $event)
    <li @class(['is-staff-only' => $event['note'] === \App\Enums\OrderNoteType::Admin])>
      <span class="timeline__dot"></span>
      <span class="timeline__text">
        @if ($event['note'])
          <span class="note-tag note-tag--{{ $event['note']->value }}">{{ $event['note']->label() }}</span>
          <span class="timeline__note">{{ $event['text'] }}</span>
        @else
          {{ $event['text'] }}
        @endif
        <small>{{ $event['time'] }}</small>
      </span>
    </li>
  @endforeach
</ol>
