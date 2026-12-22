{{-- One field of the order page's edit form. Errors from the server are written into the last line by admin-order.js. --}}
@props(['name', 'label', 'value' => null, 'type' => 'text', 'max' => 255, 'optional' => false, 'wide' => false])
<div @class(['edit-field', 'edit-field--wide' => $wide || $type === 'textarea'])>
  <label for="edit-{{ $name }}">{{ $label }}@if ($optional) <span>(optional)</span>@endif</label>
  @if ($type === 'textarea')
    <textarea id="edit-{{ $name }}" name="{{ $name }}" form="edit-order" rows="2" maxlength="{{ $max }}" aria-describedby="edit-{{ $name }}-error">{{ $value }}</textarea>
  @elseif ($type === 'select')
    <select id="edit-{{ $name }}" name="{{ $name }}" form="edit-order" aria-describedby="edit-{{ $name }}-error">{{ $slot }}</select>
  @else
    <input id="edit-{{ $name }}" name="{{ $name }}" type="{{ $type }}" form="edit-order" value="{{ $value }}" maxlength="{{ $max }}" autocomplete="off" aria-describedby="edit-{{ $name }}-error">
  @endif
  <span class="edit-field__error" id="edit-{{ $name }}-error" data-error="{{ $name }}"></span>
</div>
