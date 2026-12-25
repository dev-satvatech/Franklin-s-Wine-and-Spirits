{{-- $cancel: url and until, or null when the guest can't cancel. $phone --}}
<p style="margin:0 0 16px;">@if ($cancel)Can’t make it? <a href="{{ $cancel['url'] }}" style="color:#5a192c;">Cancel your booking</a> by {{ $cancel['until'] }} so someone else can come. Questions? Call us at {{ $phone }}.@else{{ "Can’t make it, or questions? Call us at {$phone}." }}@endif</p>
