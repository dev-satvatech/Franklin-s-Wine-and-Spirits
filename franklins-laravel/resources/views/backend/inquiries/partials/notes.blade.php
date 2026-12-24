{{-- $notes, newest first. Drawn again when one is added or emailed. --}}
@if ($notes === [])
  <p class="info__muted">No notes yet.</p>
@else
  <ul class="inquiry-notes" role="list">
    @foreach ($notes as $note)
      <li @class(['inquiry-note', 'is-customer' => $note['fromCustomer']])>
        <div class="inquiry-note__head">
          <strong>{{ $note['name'] }}</strong>
          <span @class(['note-tag', 'note-tag--customer' => $note['fromCustomer']])>{{ $note['author']->label() }}</span>
          <span class="info__muted">{{ $note['email'] }}</span>
        </div>
        <p class="inquiry-words">{{ $note['body'] }}</p>
        <div class="inquiry-row">
          <span class="info__muted">{{ $note['time'] }}@if ($note['emailed'])<br>{{ $note['emailed'] }}@endif</span>
          @if ($note['emailUrl'])
          <form method="post" action="{{ $note['emailUrl'] }}" data-ajax="email">
            @csrf
            <button type="submit" class="btn btn--sm btn--secondary" aria-label="Send email with the note of {{ $note['time'] }}"><x-backend.icon name="mail" class="icon" style="width:14px;height:14px" />Send Email</button>
          </form>
          @endif
        </div>
      </li>
    @endforeach
  </ul>
@endif
