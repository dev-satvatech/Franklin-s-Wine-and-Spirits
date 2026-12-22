{{-- A side menu link. Without a route the page is not built yet: the link shows but can't be used. --}}
@props(['label', 'icon', 'route' => null, 'active' => null, 'count' => 0, 'countLabel' => ''])
@if ($route)
  @php($current = request()->routeIs($active ?? $route))
  <a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $current]) @if ($current) aria-current="page" @endif>
    <x-backend.icon :name="$icon" class="icon" />
    <span class="nav-link__label">{{ $label }}</span>
    @if ($count > 0)<span class="nav-link__count" aria-label="{{ $count }} {{ $countLabel }}">{{ $count }}</span>@endif
  </a>
@else
  <a class="nav-link" role="link" aria-disabled="true" title="Coming later">
    <x-backend.icon :name="$icon" class="icon" />
    <span class="nav-link__label">{{ $label }}</span>
  </a>
@endif
