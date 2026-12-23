@use('App\Http\Requests\Backend\Storefront\HomeBannerRequest')
@use('App\Models\HomeBanner')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications', 'admin-banners'], 'js' => ['admin-banners']])

@php($new = ! $banner->exists)
@section('title', $new ? 'Add banner' : 'Edit banner')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.pages.index'), 'label' => 'Back to banners'])
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $new ? 'Add banner' : 'Edit banner' }}</h1>
    <p class="page-head__meta">{{ $new ? 'It goes to the end of the home page’s slider. You can move it afterwards.' : 'A slide of the home page’s slider.' }}</p>
  </div>
</div>

<section class="card news-form">
  @include('backend.pages.partials.image-guide')

  <form method="post" enctype="multipart/form-data" action="{{ $new ? route('admin.pages.banners.store') : route('admin.pages.banners.update', $banner) }}" class="settings-form" data-once>
    @csrf
    @unless ($new) @method('PUT') @endunless

    @foreach ([
        [HomeBanner::IMAGE, 'Banner image', false, 'JPG, PNG or WebP, up to 1 MB. 1920 × 600 px, or the same shape.'],
        [HomeBanner::PHONE_IMAGE, 'Phone image', true, 'JPG, PNG or WebP, up to 1 MB. 800 × 960 px, or the same shape. Without it phones show the wide image, where text gets very small.'],
    ] as [$name, $label, $optional, $help])
      @php($size = HomeBannerRequest::SIZES[$name])
      @php($current = $banner->imageUrl($name))
      <div class="edit-field">
        <label for="{{ $name }}">{{ $label }} @if ($optional)<span>(optional)</span>@endif</label>
        <img class="banner-preview" src="{{ $current }}" alt="{{ $label }}" data-preview-of="{{ $name }}" @unless ($current) hidden @endunless>
        <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" @required($new && ! $optional) aria-describedby="{{ $name }}-help {{ $name }}-info {{ $name }}-error" @error($name) aria-invalid="true" @enderror
          data-banner-file data-shape="{{ $size['width'] / $size['height'] }}" data-tolerance="{{ HomeBannerRequest::SHAPE_TOLERANCE }}" data-min="{{ $size['min'] }}" data-max="{{ $size['max'] }}" data-max-kb="{{ HomeBannerRequest::MAX_IMAGE }}" data-good-kb="{{ HomeBannerRequest::RECOMMENDED_IMAGE }}" data-size-message="{{ HomeBannerRequest::sizeMessage($name, '{w}', '{h}') }}">
        <span class="settings-hint" id="{{ $name }}-help">{{ $help }}@if ($current) A new one replaces the image above.@endif</span>
        <span class="banner-info" id="{{ $name }}-info" role="status"></span>
        <span class="edit-field__error" id="{{ $name }}-error">@error($name){{ $message }}@enderror</span>
        @if ($optional && $current)
          <label class="email-check"><input type="checkbox" name="remove_phone_image" value="1" @checked(old('remove_phone_image'))>Remove the phone image</label>
        @endif
      </div>
    @endforeach

    <fieldset class="choices">
      <legend>Which file the website loads</legend>
      @foreach ([
          ['0', 'Optimized WebP', 'A smaller copy made automatically, so the home page loads faster. Recommended.'],
          ['1', 'Original image', 'The file exactly as you uploaded it.'],
      ] as [$value, $title, $text])
        <label class="choice">
          <input type="radio" name="use_original" value="{{ $value }}" @checked((string) old('use_original', (int) $banner->home_banner_use_original) === $value)>
          <span><strong>{{ $title }}</strong><small>{{ $text }}</small></span>
        </label>
      @endforeach
      <span class="edit-field__error">@error('use_original'){{ $message }}@enderror</span>
    </fieldset>

    <div class="edit-field">
      <label for="alt">Image text</label>
      <input id="alt" name="alt" type="text" maxlength="255" required value="{{ old('alt', $banner->home_banner_alt) }}" aria-describedby="alt-help alt-error" @error('alt') aria-invalid="true" @enderror>
      <span class="settings-hint" id="alt-help">The words in the image, for people who can’t see it and for search engines. For example: Holiday sale, 20% off all red wine.</span>
      <span class="edit-field__error" id="alt-error">@error('alt'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <label for="url">Link <span>(optional)</span></label>
      <input id="url" name="url" type="text" inputmode="url" maxlength="500" placeholder="/deals" value="{{ old('url', $banner->home_banner_url) }}" aria-describedby="url-help url-error" @error('url') aria-invalid="true" @enderror>
      <span class="settings-hint" id="url-help">Where a click on the banner goes: a page of this website, such as /deals, or a full address starting with https://.</span>
      <span class="edit-field__error" id="url-error">@error('url'){{ $message }}@enderror</span>
    </div>

    <div class="edit-field">
      <input type="hidden" name="active" value="0">
      <label class="switch" for="active">
        <span>Show it on the home page</span>
        <input id="active" name="active" type="checkbox" role="switch" value="1" class="sr-only" @checked(old('active', $banner->home_banner_is_active))>
        <span class="switch__track" aria-hidden="true"></span>
      </label>
    </div>

    <div class="settings-form__actions">
      <button type="submit" class="btn btn--primary">{{ $new ? 'Save banner' : 'Save changes' }}</button>
    </div>
  </form>
</section>
@endsection
