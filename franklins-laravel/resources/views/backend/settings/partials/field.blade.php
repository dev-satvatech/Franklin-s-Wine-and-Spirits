{{-- One option as a form field. $field: OptionField. --}}
@php
  $id = "option-{$field->id}";
  $name = "options[{$field->id}]";
  $path = "options.{$field->id}";
  $control = $field->control();
  $value = old($path, $field->formValue());
  $value = $control === 'hours' || is_scalar($value) ? $value : '';
@endphp
@if ($control === 'hours')
  <fieldset class="hours edit-field--wide">
    <legend>{{ $field->label() }} <code>{{ $field->key }}</code></legend>
    @foreach ($field::DAYS as $day)
      @php
        $open = is_string($value[$day]['open'] ?? null) ? $value[$day]['open'] : '';
        $close = is_string($value[$day]['close'] ?? null) ? $value[$day]['close'] : '';
        $closed = old($path) !== null ? ! empty($value[$day]['closed']) : $open === '';
        $dayName = ucfirst($day);
      @endphp
      <div class="hours__day edit-field" data-hours-day>
        <span class="hours__name">{{ $dayName }}</span>
        <input id="{{ $id }}-{{ $day }}-open" name="{{ $name }}[{{ $day }}][open]" type="time" value="{{ $open }}" aria-label="{{ $field->label() }}, {{ $dayName }}, opens" aria-describedby="{{ $id }}-{{ $day }}-error" @readonly($closed)>
        <span class="hours__to">to</span>
        <input id="{{ $id }}-{{ $day }}-close" name="{{ $name }}[{{ $day }}][close]" type="time" value="{{ $close }}" aria-label="{{ $field->label() }}, {{ $dayName }}, closes" aria-describedby="{{ $id }}-{{ $day }}-error" @readonly($closed)>
        <label class="email-check"><input type="checkbox" name="{{ $name }}[{{ $day }}][closed]" value="1" aria-label="{{ $field->label() }}, {{ $dayName }}, closed" @checked($closed) data-hours-closed>Closed</label>
        <span class="edit-field__error" id="{{ $id }}-{{ $day }}-error" data-error="{{ $path }}.{{ $day }}">{{ $errors->first("{$path}.{$day}.*") }}</span>
      </div>
    @endforeach
    <span class="edit-field__error" data-error="{{ $path }}">{{ $errors->first($path) }}</span>
  </fieldset>
@else
  <div @class(['edit-field', 'edit-field--wide' => $field->wide()])>
    @if ($control === 'switch')
      <input type="hidden" name="{{ $name }}" value="0">
      <label class="switch" for="{{ $id }}">
        <span>{{ $field->label() }} <code>{{ $field->key }}</code></span>
        <input id="{{ $id }}" name="{{ $name }}" type="checkbox" role="switch" value="1" class="sr-only" aria-describedby="{{ $id }}-help" @checked($value)>
        <span class="switch__track" aria-hidden="true"></span>
      </label>
    @else
      <label for="{{ $id }}">{{ $field->label() }} <code>{{ $field->key }}</code></label>
      @if ($control === 'textarea' || $control === 'json')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ min(12, max(3, substr_count((string) $value, "\n") + 1)) }}" @class(['settings-json' => $control === 'json']) @if ($field->isRichText()) data-rich-text @endif @if ($control === 'json') spellcheck="false" @endif aria-describedby="{{ $id }}-help" @error($path) aria-invalid="true" @enderror>
{{ $value }}</textarea>
      @elseif ($control === 'select')
        <select id="{{ $id }}" name="{{ $name }}" aria-describedby="{{ $id }}-help" @error($path) aria-invalid="true" @enderror>
          @foreach ($field->choices() as $group => $choices)
            <optgroup label="{{ $group }}">
              @foreach ($choices as $choice)
                <option value="{{ $choice }}" @selected($choice === $value)>{{ str_replace('_', ' ', $choice) }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $control }}" @if ($field->key === \App\Services\Settings\StoreSettings::TAX_RATE) min="0" max="{{ \App\Services\Settings\StoreSettings::MAX_TAX_RATE }}" step="0.01" @elseif ($control === 'number') step="any" @endif value="{{ $value }}" autocomplete="off" aria-describedby="{{ $id }}-help" @error($path) aria-invalid="true" @enderror>
      @endif
    @endif
    <span id="{{ $id }}-help">
      @if ($field->hint() !== '')<span class="settings-hint">{{ $field->hint() }}</span>@endif
      <span class="edit-field__error" data-error="{{ $path }}">{{ $errors->first($path) }}</span>
    </span>
  </div>
@endif
