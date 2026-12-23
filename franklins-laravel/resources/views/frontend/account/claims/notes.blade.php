{{-- The notes on a claim, oldest first. Drawn again by claim.js after a new one. --}}
@if ($notes === [])
  <p>No notes yet.</p>
@else
  <ul class="claim-notes" role="list">
    @foreach ($notes as $note)
      <li @class(['claim-note', 'claim-note--mine' => $note['mine']])>
        <strong>{{ $note['author'] }}</strong>
        <p class="claim-words">{{ $note['text'] }}</p>
        <small>{{ $note['time'] }}</small>
      </li>
    @endforeach
  </ul>
@endif
