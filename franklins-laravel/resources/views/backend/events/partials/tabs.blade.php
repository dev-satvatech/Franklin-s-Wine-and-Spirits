{{-- List, Calendar and Settings. $tab. The first two keep the filters; admin-list.js opens them without reloading. --}}
@php($query = $tab === 'settings' ? [] : Arr::except(request()->query(), ['page', 'view', 'suggest']))
<nav class="tabs" aria-label="Events">
  <a class="tab" href="{{ route('admin.events.index', $query) }}" @if ($tab === 'list') aria-current="page" @endif>List</a>
  <a class="tab" href="{{ route('admin.events.index', $query + ['view' => 'calendar']) }}" @if ($tab === 'calendar') aria-current="page" @endif>Calendar</a>
  @can('manage-settings')
    <a class="tab" href="{{ route('admin.events.settings') }}" @if ($tab === 'settings') aria-current="page" @endif>Settings</a>
  @endcan
</nav>
