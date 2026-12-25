{{--
  Several choices in one field (Select2, admin-multi-select.js), with its label, hint and error as in field.blade.php. $options: value => text;
  with $url only the chosen ones, and the rest is asked for while typing. $send: names of other fields of the form to ask with. $selected: the chosen values.
--}}
@props(['name', 'label', 'options', 'selected' => [], 'url' => null, 'send' => null, 'hint' => null, 'placeholder' => '', 'search' => 'Search', 'optional' => true])
@php($chosen = array_map(strval(...), $errors->any() ? (array) old($name, []) : $selected))
<div class="edit-field edit-field--wide">
  <label for="{{ $name }}">{{ $label }}@if ($optional) <span>(optional)</span>@endif</label>
  <select id="{{ $name }}" name="{{ $name }}[]" multiple data-multi-select @if ($url) data-url="{{ $url }}" @endif @if ($send) data-send="{{ $send }}" @endif data-placeholder="{{ $placeholder }}" data-search-label="{{ $search }}" aria-describedby="{{ $name }}-error{{ $hint ? ' '.$name.'-hint' : '' }}">
    @foreach ($options as $value => $text)
      @if (! $url || in_array((string) $value, $chosen, true))
        <option value="{{ $value }}" @selected(in_array((string) $value, $chosen, true))>{{ $text }}</option>
      @endif
    @endforeach
  </select>
  @if ($hint)<span class="settings-hint" id="{{ $name }}-hint">{{ $hint }}</span>@endif
  <span class="edit-field__error" id="{{ $name }}-error" data-error="{{ $name }}">{{ $errors->first($name) ?: $errors->first($name.'.*') }}</span>
</div>
