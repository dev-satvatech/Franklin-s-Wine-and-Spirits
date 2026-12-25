@use('App\Services\Notifications\NotificationTypes')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications'], 'js' => ['admin-settings']])

@section('title', 'Notification types')

@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Notification types</h1>
    <p class="page-head__meta">Choose which orders, event bookings and inquiries notify staff, and who gets each one. Changes count from the next event on.</p>
  </div>
</div>

@foreach ($groups as $group => $types)
  <h2 class="type-group" id="group-{{ Str::slug($group) }}">{{ $group }}</h2>
  <div class="type-grid">
    @foreach ($types as ['event' => $event, 'type' => $type])
      @php($key = $event->value)
      <section class="card" aria-labelledby="type-{{ $key }}">
        <div>
          <h3 class="card__title" id="type-{{ $key }}">{{ $event->label() }}</h3>
          <p class="card__sub">{{ $event->description() }}</p>
        </div>
        <form method="post" action="{{ route('admin.notification-types.update', $key) }}" class="settings-form" novalidate data-settings-form>
          @csrf
          @method('PUT')
          <div class="edit-field">
            <input type="hidden" name="enabled" value="0">
            <label class="switch" for="{{ $key }}-enabled">
              <span>Send this notification</span>
              <input id="{{ $key }}-enabled" name="enabled" type="checkbox" role="switch" value="1" class="sr-only" aria-describedby="{{ $key }}-error" @checked($type->notification_type_enabled)>
              <span class="switch__track" aria-hidden="true"></span>
            </label>
            <span class="edit-field__error" id="{{ $key }}-error" data-error="enabled"></span>
          </div>
          <fieldset class="choices">
            <legend>Everyone with this role</legend>
            @foreach (NotificationTypes::ROLE_LABELS as $role => $label)
              <label class="email-check"><input type="checkbox" name="roles[]" value="{{ $role }}" @checked(in_array($role, $type->notification_type_roles, true))>{{ $label }}</label>
            @endforeach
            <span class="edit-field__error" data-error="roles"></span>
          </fieldset>
          <fieldset class="choices">
            <legend>Also these people</legend>
            <div class="choices__scroll">
              @foreach ($staff as $person)
                <label class="email-check"><input type="checkbox" name="users[]" value="{{ $person->getKey() }}" @checked($type->users->contains($person))><span>{{ $person->fullName() }} <small>{{ $person->isAdmin() ? 'Admin' : 'Shop manager' }}</small></span></label>
              @endforeach
            </div>
            <span class="edit-field__error" data-error="users"></span>
          </fieldset>
          <div class="settings-form__actions">
            <button type="submit" class="btn btn--primary" aria-label="Save {{ $event->label() }}">Save changes</button>
          </div>
        </form>
      </section>
    @endforeach
  </div>
@endforeach
@endsection
