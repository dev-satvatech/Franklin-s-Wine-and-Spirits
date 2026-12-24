{{--
  The status of an edit form as an on/off switch. The checkbox sends $on; switched off, the hidden field sends $off.
  $value: the status now. $label, $yes and $no: for a switch that is not about the status. $id: only needed when a page has the field twice. $hint and $bag as in field.blade.php.
--}}
@props(['name', 'value', 'on' => '1', 'off' => '0', 'hint' => null, 'wide' => false, 'id' => $name, 'bag' => 'default', 'label' => 'Status', 'yes' => 'Active', 'no' => 'Inactive'])
@php
  $failed = $errors->getBag($bag);
  $value = $failed->any() ? old($name, $value) : $value;
@endphp
<div @class(['edit-field', 'edit-field--wide' => $wide])>
  <span class="edit-field__caption" id="{{ $id }}-label">{{ $label }}</span>
  <input type="hidden" name="{{ $name }}" value="{{ $off }}">
  <label class="switch switch--status" for="{{ $id }}">
    <span class="switch__on" aria-hidden="true">{{ $yes }}</span><span class="switch__off" aria-hidden="true">{{ $no }}</span>
    <input id="{{ $id }}" name="{{ $name }}" type="checkbox" role="switch" value="{{ $on }}" class="sr-only" aria-labelledby="{{ $id }}-label {{ $id }}-active" aria-describedby="{{ $id }}-error{{ $hint ? ' '.$id.'-hint' : '' }}" @checked((string) $value === (string) $on)>
    <span class="switch__track" aria-hidden="true"></span>
    <span class="sr-only" id="{{ $id }}-active" aria-hidden="true">{{ Str::lower($yes) }}</span>
  </label>
  @if ($hint)<span class="settings-hint" id="{{ $id }}-hint">{{ $hint }}</span>@endif
  <span class="edit-field__error" id="{{ $id }}-error" data-error="{{ $name }}">{{ $failed->first($name) }}</span>
</div>
