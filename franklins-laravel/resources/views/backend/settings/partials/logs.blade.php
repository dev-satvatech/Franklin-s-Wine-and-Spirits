{{-- When old login logs are deleted, and Flush Logs. $logs: LogCleanup. Drawn again after each button. --}}
@php
  $count = $logs->count();
  $last = $logs->lastRun();
  $age = number_format($logs->days()).' '.Str::plural('day', $logs->days());
@endphp
<h2 class="card__title" id="logs-title" tabindex="-1">Automatic Log Cleanup</h2>
<p class="settings-text">Deletes <x-backend.link can="storeback.login-logs" :href="route('admin.login-logs.index')">login logs</x-backend.link> older than {{ $age }}. Newer ones are kept.</p>

@can('storeback.delete-login-logs')
<form method="post" action="{{ route('admin.settings.logs.update') }}" class="settings-side-form" novalidate data-panel-form data-failed="The log cleanup was not saved">
  @csrf
  @method('PUT')
  <div class="edit-field">
    <label for="log-frequency">How often</label>
    <select id="log-frequency" name="frequency" aria-describedby="log-frequency-error" @error('frequency') aria-invalid="true" @enderror>
      @foreach ($logs::FREQUENCIES as $value => $choice)
        <option value="{{ $value }}" @selected(old('frequency', $logs->frequency()) === $value)>{{ $choice['label'] }}</option>
      @endforeach
    </select>
    <span class="edit-field__error" id="log-frequency-error" data-error="frequency">@error('frequency'){{ $message }}@enderror</span>
  </div>
  <div class="edit-field">
    <label for="log-time">Time (store time)</label>
    <input id="log-time" name="time" type="time" value="{{ old('time', $logs->time()) }}" aria-describedby="log-time-error" @error('time') aria-invalid="true" @enderror>
    <span class="edit-field__error" id="log-time-error" data-error="time">@error('time'){{ $message }}@enderror</span>
  </div>
  <div class="edit-field">
    <label for="log-days">Delete logs older than (days)</label>
    <span class="settings-row">
      <input id="log-days" name="days" type="number" inputmode="numeric" step="1" min="{{ $logs::MIN_DAYS }}" max="{{ $logs::MAX_DAYS }}"
        value="{{ old('days', $logs->days()) }}" aria-describedby="log-days-help" @error('days') aria-invalid="true" @enderror>
      <button type="submit" class="btn btn--secondary" aria-label="Save log cleanup">Save</button>
    </span>
    <span id="log-days-help">
      <span class="settings-hint">365 is one year. A lower number deletes more logs at the next cleanup.</span>
      <span class="edit-field__error" data-error="days">@error('days'){{ $message }}@enderror</span>
    </span>
  </div>
</form>
@endcan

<dl class="kv kv--rows">
  <div><dt>Next cleanup</dt><dd>{{ $logs->nextRun()->format('M j, Y, g:i A') }}</dd></div>
  <div><dt>Last cleanup</dt><dd>{{ $last ? $last['at']->format('M j, Y, g:i A').', '.number_format($last['deleted']).' deleted' : 'Not yet' }}</dd></div>
  <div><dt>Logs now</dt><dd>{{ number_format($count) }}</dd></div>
</dl>

@can('storeback.delete-login-logs')
<button type="button" class="btn btn--danger-outline btn--block" data-dialog-open="flush-logs-dialog" @disabled($count === 0)>
  <x-backend.icon name="trash" class="icon" />
  Flush Logs
</button>

<dialog class="dialog" id="flush-logs-dialog" aria-labelledby="flush-logs-title">
  <form method="post" action="{{ route('admin.settings.logs.flush') }}" class="dialog__form" data-panel-form data-failed="The logs were not deleted">
    @csrf
    @method('DELETE')
    <h2 class="card__title" id="flush-logs-title">Delete all login logs?</h2>
    <p>This deletes every login log, also the ones from today, not only those older than {{ $age }}. This can’t be undone.</p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--danger-outline">Delete all logs</button>
    </div>
  </form>
</dialog>
@endcan
