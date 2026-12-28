{{-- The fields of a form with its save button. $can: the permission to save it; without it the fields can be read but not changed. $button: the words on the button. --}}
@props(['can', 'button'])
@php($may = Gate::allows($can))
<fieldset class="editable" @disabled(! $may)>
  {{ $slot }}
</fieldset>
@if ($may)
  <div class="settings-form__actions"><button type="submit" class="btn btn--primary">{{ $button }}</button></div>
@endif
