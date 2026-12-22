<section class="card" id="activity" aria-labelledby="activity-title">
  <h2 class="card__title" id="activity-title">Activity</h2>
  <form method="post" action="{{ route('admin.orders.notes.store', $o['number']) }}" class="note-form" data-once data-view>
    @csrf
    <label for="note" class="sr-only">Note</label>
    <textarea id="note" name="note" rows="2" maxlength="1000" placeholder="Write a note" required>{{ old('note') }}</textarea>
    <div class="note-form__row">
      <label for="note-type" class="sr-only">Who can see the note</label>
      <select id="note-type" name="note_type" class="input-select">
        @foreach (\App\Enums\OrderNoteType::cases() as $type)
          <option value="{{ $type->value }}" @selected(old('note_type') === $type->value)>{{ $type->label() }}: {{ $type->hint() }}</option>
        @endforeach
      </select>
      <button type="submit" class="btn btn--secondary">Add note</button>
    </div>
  </form>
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
</section>
