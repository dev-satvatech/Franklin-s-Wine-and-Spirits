{{-- Deletes a row of the list; admin-catalog.js asks first and draws the list again. $can: the permission, $url, $name, $blocked: why it can't be deleted now, or null --}}
@can($can)
  <form method="post" action="{{ $url }}" class="row-delete" data-row-delete data-confirm="Delete “{{ $name }}”?">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn--sm btn--danger-outline" @if ($blocked ?? null) disabled title="{{ $blocked }}" @endif>Delete<span class="sr-only"> {{ $name }}</span></button>
  </form>
@endcan
