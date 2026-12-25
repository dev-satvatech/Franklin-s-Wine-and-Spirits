{{-- Default or changed words, and who changed them last. $changed, $when, $by --}}
<span class="pill {{ $changed ? 'pill--success' : 'pill--neutral' }}">{{ $changed ? 'Changed words' : 'Default words' }}</span>
@if ($when)<span class="settings-hint">Last changed {{ $when }}{{ $by ? ' by '.$by : '' }}</span>@endif
