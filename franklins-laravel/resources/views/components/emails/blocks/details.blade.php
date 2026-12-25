{{-- $rows: label => value. $title and $message (label and long text) only when there is one. --}}
<div style="margin:0 0 28px;">
@isset ($title)
<p style="margin:0 0 4px;"><strong>{{ $title }}</strong></p>
@endisset
<x-emails.rows :rows="$rows" />
@if ($message[1] ?? null)
<p style="margin:16px 0 4px;"><strong>{{ $message[0] }}</strong></p>
<p style="margin:0;">{!! nl2br(e($message[1])) !!}</p>
@endif
</div>
