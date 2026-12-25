{{-- $notes: body and by, who and when --}}
<p style="margin:0 0 4px;"><strong>Notes</strong></p>
@foreach ($notes as $note)
<p style="margin:0 0 12px;">{!! nl2br(e($note['body'])) !!}<br><span style="font-size:14px;color:#6b5a60;">{{ $note['by'] }}</span></p>
@endforeach
