{{-- A link to another part of the Admin Panel. $can: the permission of the page it opens; without it only the words are shown. --}}
@props(['can', 'href'])
@can($can)<a href="{{ $href }}" {{ $attributes }}>{{ $slot }}</a>@else<span>{{ $slot }}</span>@endcan
