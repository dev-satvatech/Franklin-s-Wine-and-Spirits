@use('App\Enums\AnnouncementDisplay')
@use('App\Enums\AnnouncementType')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications']])

@php($new = ! $announcement->exists)
@section('title', $new ? 'New announcement' : 'Edit announcement')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.announcements.index'), 'label' => 'Back to announcements'])
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $new ? 'New announcement' : 'Edit announcement' }}</h1>
    <p class="page-head__meta">{{ $new ? 'Shown at the top of the Admin Panel to every admin and shop manager.' : 'People who already saw a “Show once” announcement won’t be shown it again.' }}</p>
  </div>
</div>

<section class="card news-form">
  <form method="post" action="{{ $new ? route('admin.announcements.store') : route('admin.announcements.update', $announcement) }}" class="settings-form" data-once>
    @csrf
    @unless ($new) @method('PUT') @endunless

    <div class="edit-field">
      <label for="title">Title</label>
      <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title', $announcement->staff_announcement_title) }}" aria-describedby="title-error" @error('title') aria-invalid="true" @enderror>
      <span class="edit-field__error" id="title-error">@error('title'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <label for="body">Message</label>
      <textarea id="body" name="body" rows="5" maxlength="2000" required aria-describedby="body-error" @error('body') aria-invalid="true" @enderror>
{{ old('body', $announcement->staff_announcement_body) }}</textarea>
      <span class="edit-field__error" id="body-error">@error('body'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <label for="type">Type</label>
      <select id="type" name="type" aria-describedby="type-error">
        @foreach (AnnouncementType::cases() as $type)
          <option value="{{ $type->value }}" @selected(old('type', $announcement->staff_announcement_type->value) === $type->value)>{{ $type->label() }}</option>
        @endforeach
      </select>
      <span class="edit-field__error" id="type-error">@error('type'){{ $message }}@enderror</span>
    </div>

    <fieldset class="choices">
      <legend>How it is shown</legend>
      @foreach (AnnouncementDisplay::cases() as $display)
        <label class="choice">
          <input type="radio" name="display" value="{{ $display->value }}" @checked(old('display', $announcement->staff_announcement_display->value) === $display->value)>
          <span><strong>{{ $display->label() }}</strong><small>{{ $display->hint() }}</small></span>
        </label>
      @endforeach
      <span class="edit-field__error">@error('display'){{ $message }}@enderror</span>
    </fieldset>

    <div class="settings-form__actions">
      <button type="submit" class="btn btn--primary">{{ $new ? 'Post announcement' : 'Save changes' }}</button>
    </div>
  </form>
</section>
@endsection
