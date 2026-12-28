@use('App\Services\Settings\TrackingCodes')
{{-- Codes from Google and Facebook for every customer page. $tracking: TrackingCodes. Drawn again after saving. --}}
<h2 class="card__title" id="tracking-title" tabindex="-1">Google Analytics &amp; Tracking</h2>
<p class="settings-text">Paste each code exactly as the provider gives it. An empty field adds nothing to the website. The codes run on every customer page,
  so only paste code from a provider you trust. They are left out of the Admin Panel and of pages opened with a private link from an email (reset password, cancel a booking).</p>
<form method="post" action="{{ route('admin.settings.tracking.update') }}" class="settings-form" novalidate autocomplete="off" data-panel-form data-failed="The tracking codes were not saved">
  @csrf
  @method('PUT')
  <div class="settings-fields">
    @foreach ($tracking->all() as $key => $code)
      @php($field = TrackingCodes::FIELDS[$key])
      <div class="edit-field edit-field--wide">
        <label for="{{ $key }}">{{ $field['label'] }}</label>
        <textarea id="{{ $key }}" name="{{ $key }}" rows="7" maxlength="{{ TrackingCodes::MAX_LENGTH }}" class="settings-json" spellcheck="false" autocapitalize="off" aria-describedby="{{ $key }}-help" @error($key) aria-invalid="true" @enderror>
{{ old($key, $code) }}</textarea>
        <span id="{{ $key }}-help">
          <span class="settings-hint">{{ $field['hint'] }}</span>
          <span class="edit-field__error" data-error="{{ $key }}">{{ $errors->first($key) }}</span>
        </span>
      </div>
    @endforeach
  </div>
  <div class="settings-form__actions">
    <button type="submit" class="btn btn--primary" aria-label="Save Google Analytics &amp; Tracking">Save changes</button>
  </div>
</form>
