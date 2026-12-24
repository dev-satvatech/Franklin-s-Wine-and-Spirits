{{-- Deleting a department, category, tag, brand or coupon, for admins. $url, $noun, $name, $blocked: why it can't be deleted now, or null, $note --}}
@can('delete-catalog')
  <section class="card" aria-labelledby="delete-title">
    <h2 class="card__title" id="delete-title">Delete this {{ $noun }}</h2>
    <p class="settings-text">{{ $blocked ?? $note }}</p>
    <form method="post" action="{{ $url }}" data-confirm-form data-confirm="Delete “{{ $name }}”?">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn--danger-outline btn--block" @disabled($blocked)><x-backend.icon name="trash" class="icon" />Delete {{ $noun }}</button>
    </form>
    @error('delete')<p class="edit-field__error" role="alert">{{ $message }}</p>@enderror
  </section>
  @include('backend.partials.confirm-dialog')
@endcan
