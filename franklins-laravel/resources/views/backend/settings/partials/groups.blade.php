{{-- One card per group of options, each saved on its own. $groups: title => OptionField list. --}}
@forelse ($groups as $title => $fields)
  <section class="card" aria-labelledby="group-{{ $loop->index }}">
    <h2 class="card__title" id="group-{{ $loop->index }}">{{ $title }}</h2>
    <form method="post" action="{{ route('admin.settings.options.update') }}" class="settings-form" novalidate data-settings-form>
      @csrf
      @method('PUT')
      <div class="settings-fields">
        @foreach ($fields as $field)
          @include('backend.settings.partials.field')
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
