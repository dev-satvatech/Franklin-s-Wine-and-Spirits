@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications']])

@php($new = ! $notification->exists)
@section('title', $new ? 'New website notification' : 'Edit website notification')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.site-notifications.index'), 'label' => 'Back to website notifications'])
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $new ? 'New website notification' : 'Edit website notification' }}</h1>
    <p class="page-head__meta">Everyone who opens the website’s Notifications page can read it.</p>
  </div>
</div>

<section class="card news-form">
  <form method="post" enctype="multipart/form-data" action="{{ $new ? route('admin.site-notifications.store') : route('admin.site-notifications.update', $notification) }}" class="settings-form" data-once>
    @csrf
    @unless ($new) @method('PUT') @endunless

    <div class="edit-field">
      <label for="title">Title</label>
      <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title', $notification->site_notification_title) }}" aria-describedby="title-error" @error('title') aria-invalid="true" @enderror>
      <span class="edit-field__error" id="title-error">@error('title'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <label for="body">Description</label>
      <textarea id="body" name="body" rows="5" maxlength="600" required aria-describedby="body-help body-error" @error('body') aria-invalid="true" @enderror>
{{ old('body', $notification->site_notification_body) }}</textarea>
      <span class="settings-hint" id="body-help">Two to four sentences read best. At most 600 characters.</span>
      <span class="edit-field__error" id="body-error">@error('body'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <label for="url">Link <span>(optional)</span></label>
      <input id="url" name="url" type="text" inputmode="url" maxlength="500" placeholder="/deals" value="{{ old('url', $notification->site_notification_url) }}" aria-describedby="url-help url-error" @error('url') aria-invalid="true" @enderror>
      <span class="settings-hint" id="url-help">A page of this website, such as /deals, or a full address starting with https://.</span>
      <span class="edit-field__error" id="url-error">@error('url'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <label for="image">Image <span>(optional)</span></label>
      @if ($notification->imageUrl())
        <img class="news-form__image" src="{{ $notification->imageUrl() }}" alt="The image it has now">
      @endif
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help image-error" @error('image') aria-invalid="true" @enderror>
      <span class="settings-hint" id="image-help">JPG, PNG or WebP, up to 5 MB. A wide picture fits best.@if ($notification->imageUrl()) A new one replaces the image above.@endif</span>
      <span class="edit-field__error" id="image-error">@error('image'){{ $message }}@enderror</span>
      @if ($notification->imageUrl())
        <label class="email-check"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>Remove the image</label>
      @endif
    </div>

    <div class="edit-field">
      <input type="hidden" name="published" value="0">
      <label class="switch" for="published">
        <span>Show it on the website</span>
        <input id="published" name="published" type="checkbox" role="switch" value="1" class="sr-only" @checked(old('published', $new || $notification->isPublished()))>
        <span class="switch__track" aria-hidden="true"></span>
      </label>
    </div>

    <div class="settings-form__actions">
      <button type="submit" class="btn btn--primary">{{ $new ? 'Save notification' : 'Save changes' }}</button>
    </div>
  </form>
</section>
@endsection
