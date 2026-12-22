{{--
  One labelled form field in the site's style (same markup as the checkout form), with its hint
  and server-side error wired up for screen readers.
  Usage: <x-frontend.field name="email" label="Email" type="email" autocomplete="email" required />
  Several forms on one page: give each its form request's error bag, bag="profile".
  Passwords: add :reveal="true" for a Show/Hide button (works only with JavaScript; hidden without it).
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'hint' => null,
    'optional' => false,
    'value' => null,
    'reveal' => false,
    'bag' => 'default',
])
@php
  $id ??= str_replace('_', '-', $name);
  $error = $errors->getBag($bag)->first($name);
  $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
  // Typed values come back only to the form that was refused (pages can have several forms, each with its own error bag).
  $refused = $bag === 'default' || $errors->getBag($bag)->any();
  $current = $type === 'password' ? null : ($refused ? old($name, $value) : $value);
@endphp
<div class="field-wrap">
  <label class="field-wrap__label" for="{{ $id }}">{{ $label }}@if ($optional) <span class="field-wrap__opt">(optional)</span>@endif</label>
  @if ($hint)
    <p class="field-wrap__hint" id="{{ $id }}-hint">{{ $hint }}</p>
  @endif
  @if ($reveal && $type === 'password')
    {{-- Show/hide button for passwords: hidden until the page script makes it work. --}}
    <div class="field-reveal">
      <input class="field" id="{{ $id }}" name="{{ $name }}" type="password"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($error) aria-invalid="true" @endif {{ $attributes }}>
      <button class="field-reveal__btn" type="button" aria-controls="{{ $id }}" data-reveal hidden>
        <span data-reveal-text>Show</span><span class="visually-hidden"> {{ \Illuminate\Support\Str::lower($label) }}</span>
      </button>
    </div>
  @else
  <input class="field" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($current !== null) value="{{ $current }}" @endif
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($error) aria-invalid="true" @endif {{ $attributes }}>
  @endif
  @if ($error)
    <p class="field-wrap__error" id="{{ $id }}-error">{{ $error }}</p>
  @endif
</div>
