<section class="card" aria-labelledby="activity-title">
  <h2 class="card__title" id="activity-title">Activity</h2>
  <ol class="timeline">
    @foreach ($o['activity'] as $event)
      <li><span class="timeline__dot"></span><span class="timeline__text">{{ $event['text'] }}<small>{{ $event['time'] }}</small></span></li>
    @endforeach
  </ol>
  <div class="note-form">
    <label for="note" class="sr-only">Add a staff note</label>
    <input id="note" type="text" placeholder="Staff notes are coming later" disabled>
    <button type="button" class="btn btn--sm btn--secondary" disabled title="Coming later">Add note</button>
  </div>
</section>
