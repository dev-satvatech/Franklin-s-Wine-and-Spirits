{{--
  A field of an edit form, with its label, hint and error. admin-catalog.js writes errors into the last line; without JavaScript
  they come from $bag. $options: value => text, $groups: more options per department (CatalogListing::categoryGroups).
  $id: only needed when a page has the field twice. Other attributes go on the field.
  A $name such as items[0][upc] is items.0.upc in the errors and the old input.
--}}
@props(['name', 'label', 'value' => null, 'type' => 'text', 'options' => null, 'groups' => [], 'hint' => null, 'optional' => false, 'wide' => false, 'id' => $name, 'bag' => 'default'])
@php
  $failed = $errors->getBag($bag);
  $key = str_replace(['[', ']'], ['.', ''], $name);
  $value = $failed->any() ? old($key, $value) : $value;
  $described = $id.'-error'.($hint ? ' '.$id.'-hint' : '');
@endphp
<div @class(['edit-field', 'edit-field--wide' => $wide || $type === 'textarea'])>
  <label for="{{ $id }}">{{ $label }}@if ($optional) <span>(optional)</span>@endif</label>
  @if ($options !== null)
    <select id="{{ $id }}" name="{{ $name }}" aria-describedby="{{ $described }}" @if ($failed->has($key)) aria-invalid="true" @endif {{ $attributes }}>
      @foreach ($options as $option => $text)
        <option value="{{ $option }}" @selected((string) $option === (string) $value)>{{ $text }}</option>
      @endforeach
      @foreach ($groups as $group)
        <optgroup label="{{ $group['label'] }}" data-department="{{ $group['id'] }}">
          @foreach ($group['options'] as $option => $text)
            <option value="{{ $option }}" @selected((string) $option === (string) $value)>{{ $text }}</option>
          @endforeach
        </optgroup>
      @endforeach
    </select>
  @elseif ($type === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" aria-describedby="{{ $described }}" @if ($failed->has($key)) aria-invalid="true" @endif {{ $attributes->merge(['rows' => 3]) }}>
{{ $value }}</textarea>
  @else
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" aria-describedby="{{ $described }}" @if ($failed->has($key)) aria-invalid="true" @endif {{ $attributes->merge(['autocomplete' => 'off']) }}>
  @endif
  @if ($hint)<span class="settings-hint" id="{{ $id }}-hint">{{ $hint }}</span>@endif
  <span class="edit-field__error" id="{{ $id }}-error" data-error="{{ $key }}">{{ $failed->first($key) }}</span>
</div>
