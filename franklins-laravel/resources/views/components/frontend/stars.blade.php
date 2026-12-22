{{-- Star rating out of 5, filled to the exact average. Usage: <x-frontend.stars :value="4.3" /> --}}
@props(['value'])
<span {{ $attributes->class('stars') }} role="img" aria-label="{{ rtrim(rtrim(number_format($value, 1), '0'), '.') }} out of 5 stars" style="--fill: {{ round($value / 5 * 100, 1) }}%">★★★★★</span>
