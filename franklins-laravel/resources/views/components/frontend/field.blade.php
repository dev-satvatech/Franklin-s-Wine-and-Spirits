{{--
  One labelled form field in the site's style (same markup as the checkout form), with its hint
  and server-side error wired up for screen readers.
  Usage: <x-frontend.field name="email" label="Email" type="email" autocomplete="email" required />
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'hint' => null,
    'optional' => false,
    'value' => null,
])
@php
  $id ??= str_replace('_', '-', $name);
  $error = $errors->first($name);
  $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
  $current = $type === 'password' ? null : old($name, $value);
@endphp
<div class="field-wrap">
  <label class="field-wrap__label" for="{{ $id }}">{{ $label }}@if ($optional) <span class="field-wrap__opt">(optional)</span>@endif</label>
  @if ($hint)
    <p class="field-wrap__hint" id="{{ $id }}-hint">{{ $hint }}</p>
  @endif
  <input class="field" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($current !== null) value="{{ $current }}" @endif
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($error) aria-invalid="true" @endif {{ $attributes }}>
  @if ($error)
    <p class="field-wrap__error" id="{{ $id }}-error">{{ $error }}</p>
  @endif
</div>
