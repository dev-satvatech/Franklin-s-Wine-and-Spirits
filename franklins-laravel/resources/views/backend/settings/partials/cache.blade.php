{{-- The cache switch, how long data is kept and the Flush button. $cache: CacheSettings. Drawn again after each button. --}}
<div class="card__head">
  <h2 class="card__title" id="cache-title" tabindex="-1">Cache</h2>
  <span class="pill pill--dot pill--{{ $cache->enabled() ? 'success' : 'neutral' }}">{{ $cache->enabled() ? 'On' : 'Off' }}</span>
</div>
<p class="settings-text">Keeps store settings ready, so pages don’t read them from the database each time. Saving a setting here updates it at once.</p>

<form method="post" action="{{ route('admin.settings.cache.update') }}" data-panel-form data-failed="The cache was not changed">
  @csrf
  @method('PUT')
  <input type="hidden" name="enabled" value="{{ $cache->enabled() ? 0 : 1 }}">
  <button type="submit" class="switch" role="switch" aria-checked="{{ $cache->enabled() ? 'true' : 'false' }}">
    <span>Use the cache</span>
    <span class="switch__track" aria-hidden="true"></span>
  </button>
</form>

<form method="post" action="{{ route('admin.settings.cache.update') }}" class="edit-field" novalidate data-panel-form data-failed="The cache was not changed">
  @csrf
  @method('PUT')
  <label for="cache-duration">Keep data for (seconds)</label>
  <span class="settings-row">
    <input id="cache-duration" name="duration" type="number" inputmode="numeric" step="1"
      min="{{ $cache::MIN_SECONDS }}" max="{{ $cache::MAX_SECONDS }}" value="{{ old('duration', $cache->duration()) }}"
      aria-describedby="cache-duration-help" @error('duration') aria-invalid="true" @enderror>
    <button type="submit" class="btn btn--secondary" aria-label="Save cache time">Save</button>
  </span>
  <span id="cache-duration-help">
    <span class="settings-hint">3600 is one hour.</span>
    <span class="edit-field__error" data-error="duration">@error('duration'){{ $message }}@enderror</span>
  </span>
</form>

<form method="post" action="{{ route('admin.settings.cache.flush') }}" data-panel-form data-failed="The cache was not changed">
  @csrf
  <button type="submit" class="btn btn--secondary btn--block">
    <x-backend.icon name="trash" class="icon" />
    Flush cache
  </button>
</form>
