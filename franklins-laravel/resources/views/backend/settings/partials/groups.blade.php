{{-- One card per group of options, each saved on its own. $groups: title => OptionField list. The store image is
    saved by itself, as every image is, so it is outside the form; it needs $site: SiteImages::owner(). --}}
@forelse ($groups as $title => $fields)
  <section class="card" aria-labelledby="group-{{ $loop->index }}">
    <h2 class="card__title" id="group-{{ $loop->index }}">{{ $title }}</h2>
    @if ($title === \App\Services\Settings\OptionForm::DETAILS)
      <x-backend.image-slot :owner="$site" :name="$site::STORE_IMAGE" />
    @endif
    @includeWhen($title === \App\Services\Settings\OptionForm::STORE, 'backend.settings.partials.tax-rules')
    <form method="post" action="{{ route('admin.settings.options.update') }}" class="settings-form" novalidate data-settings-form>
      @csrf
      @method('PUT')
      <div class="settings-fields">
        @foreach ($fields as $field)
          @include('backend.settings.partials.field')
          @if ($field->key === \App\Services\Settings\StoreSettings::TIMEZONE)
            <div class="edit-field">
              <label for="storage-timezone">Database Storage Timezone</label>
              <input id="storage-timezone" type="text" value="{{ config('app.timezone') }}" readonly aria-describedby="storage-timezone-help">
              <span id="storage-timezone-help" class="settings-hint">Can’t be changed. Every date is stored in UTC and shown in the display timezone.</span>
            </div>
          @endif
        @endforeach
      </div>
      <div class="settings-form__actions">
        <button type="submit" class="btn btn--primary" aria-label="Save {{ $title }}">Save changes</button>
      </div>
    </form>
  </section>
@empty
  <section class="card">
    <div class="empty">
      <strong>No settings yet</strong>
      <span>Options added to the database show up here.</span>
    </div>
  </section>
@endforelse
