{{-- Status changes, emails and notified admins, newest first. Drawn again after every action. --}}
<ol class="timeline">
  @foreach ($i['history'] as $line)
    <li @class(['is-failed' => $line['failed']])>
      <span class="timeline__dot"></span>
      <span class="timeline__text">
        {{ $line['text'] }}
        @if ($line['detail'])<span class="timeline__note">“{{ $line['detail'] }}”</span>@endif
        <small>{{ $line['time'] }}</small>
      </span>
    </li>
  @endforeach
</ol>
