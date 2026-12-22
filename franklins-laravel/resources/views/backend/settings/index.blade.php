@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings'], 'js' => ['admin-settings']])

@section('title', 'Settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Settings</h1>
    <p class="page-head__meta">Changes show on the website as soon as you save them.</p>
  </div>
</div>

<div class="settings-grid">
  {{-- admin-settings.js puts the new content in here after each button. --}}
  <section class="card settings-cache" aria-labelledby="cache-title" data-cache>
    @include('backend.settings.partials.cache')
  </section>

  <div class="stack">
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
  </div>
</div>
@endsection
