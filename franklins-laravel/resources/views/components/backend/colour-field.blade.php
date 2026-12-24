{{-- A colour as text (#6f42c1, or a CSS colour) with the browser's colour picker next to it. admin-catalog.js keeps the two the same. --}}
@props(['name', 'label', 'value' => null])
@php($value = $errors->any() ? old($name, $value) : $value)
<div class="edit-field">
  <label for="{{ $name }}">{{ $label }} <span>(optional)</span></label>
  <span class="colour-field">
    <input type="color" value="{{ preg_match('/^#[0-9a-f]{6}$/i', (string) $value) ? $value : '#eef0f3' }}" aria-label="Pick the {{ Str::lower($label) }}" data-colour-for="{{ $name }}">
    <input id="{{ $name }}" name="{{ $name }}" type="text" maxlength="50" placeholder="#6f42c1" value="{{ $value }}" autocomplete="off" spellcheck="false" aria-describedby="{{ $name }}-error" @error($name) aria-invalid="true" @enderror>
  </span>
  <span class="edit-field__error" id="{{ $name }}-error" data-error="{{ $name }}">{{ $errors->first($name) }}</span>
</div>
