{{-- $delivery, $total. $instead: what to do when the driver takes no money, or null --}}
@if ($instead ?? null)
<p style="margin:0 0 16px;"><strong>To pay:</strong> {{ $total }}. {{ $instead }}</p>
@else
<p style="margin:0 0 16px;"><strong>To pay {{ $delivery ? 'the driver' : 'at pickup' }}:</strong> {{ $total }} (cash or card).</p>
@endif
