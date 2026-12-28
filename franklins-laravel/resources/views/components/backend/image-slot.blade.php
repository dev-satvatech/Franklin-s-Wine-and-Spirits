{{--
  One place for an image, or several, on a page of the Admin Panel: preview, upload, replace, order and delete. MediaController
  draws it again after each change. $owner: a model with images, $name: the name of one of its ImageSlots. Without the permission to change them
  (ImageOwners) it only shows the images. Needs admin-media.css, admin-media.js and the confirm dialog.
--}}
@use('App\Services\Media\ImageOwners')
@use('App\Services\Media\MediaSettings')
@use('App\Support\MediaUrl')
@use('Illuminate\Support\Number')
@props(['owner', 'name', 'heading' => 'h3'])
@php
  $may = Gate::allows(ImageOwners::permission($owner->getMorphClass()));
  $place = $owner::imageSlot($name);
  $images = $owner->getMedia($name);
  $builtIn = $images->isEmpty() ? $owner->builtInImage($name) : null;
  $address = ['owner' => $owner->getMorphClass(), 'id' => $owner->getKey(), 'slot' => $name];
  $id = implode('-', $address);
  $settings = app(MediaSettings::class);
  $fallback = $images->isEmpty() && $builtIn === null ? $owner->imageFallback($name) : null;
  $thing = $place->multiple ? 'image' : Str::lower($place->label);
  $ids = $images->modelKeys();
  $swap = function (int $a, int $b) use ($ids) { [$ids[$a], $ids[$b]] = [$ids[$b], $ids[$a]]; return $ids; };
@endphp
<div class="image-slot" data-image-slot data-max-kb="{{ $settings->maxUploadKb() }}" data-max-text="{{ $settings->maxUploadLabel() }}" id="{{ $id }}">
  <div class="image-slot__head">
    <{{ $heading }} class="image-slot__title" tabindex="-1" data-image-title>{{ $place->label }}</{{ $heading }}>
    @if ($place->multiple && count($ids) > 0)<span class="chip">{{ count($ids) }}</span>@endif
  </div>

  @if ($images->isNotEmpty())
    <ul class="image-slot__list" role="list">
      @foreach ($images as $i => $image)
        @php($number = $place->multiple ? 'image '.($i + 1) : $thing)
        <li class="image-tile">
          <a class="image-tile__picture" href="{{ MediaUrl::of($image) }}" target="_blank" rel="noopener"><img src="{{ MediaUrl::of($image, ['card', 'logo', 'banner', 'share', 'touch_icon', 'thumb']) }}" alt="{{ $image->alt() }}" loading="lazy"><span class="sr-only">Open {{ $number }} (opens in a new tab)</span></a>
          @if ($place->multiple && $i === 0)<span class="image-tile__main">Main image</span>@endif
          <span class="image-tile__info">{{ $image->getCustomProperty('width') ? $image->getCustomProperty('width').' × '.$image->getCustomProperty('height').' px, ' : '' }}{{ Number::fileSize($image->size, maxPrecision: 1) }}@if ($made = collect($image->versions())->filter(fn ($v, $version) => $image->hasGeneratedConversion($version))->count())<br>{{ $made }} smaller {{ Str::plural('copy', $made) }}@endif</span>
          @if ($may && $place->multiple)
            <form method="post" action="{{ route('admin.images.describe', $address + ['media' => $image->id]) }}" class="image-tile__alt" data-image-form>
              @csrf
              @method('PATCH')
              <label for="{{ $id }}-alt-{{ $image->id }}">Image text<span class="sr-only"> of {{ $number }}</span></label>
              <span class="settings-row"><input id="{{ $id }}-alt-{{ $image->id }}" name="alt" type="text" maxlength="255" value="{{ $image->alt() }}" placeholder="The product’s name" autocomplete="off"><button type="submit" class="btn btn--sm btn--secondary">Save<span class="sr-only"> text of {{ $number }}</span></button></span>
            </form>
          @endif
          @if ($may)
          <div class="image-tile__actions">
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.images.replace', $address + ['media' => $image->id]) }}" data-image-form>
              @csrf
              <input type="hidden" name="_slot" value="{{ $id }}">
              <input class="sr-only" id="{{ $id }}-file-{{ $image->id }}" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" required data-image-file>
              <label class="btn btn--sm btn--secondary" for="{{ $id }}-file-{{ $image->id }}">Replace<span class="sr-only"> {{ $number }}</span></label>
              <noscript><button type="submit" class="btn btn--sm btn--secondary">Upload</button></noscript>
            </form>
            @if ($place->multiple && count($ids) > 1)
              @foreach (array_filter([['Move earlier', '←', $i - 1, $i > 0], ['Move later', '→', $i + 1, $i < count($ids) - 1]], fn ($move) => $move[3]) as [$label, $arrow, $to])
                <form method="post" action="{{ route('admin.images.reorder', $address) }}" data-image-form>
                  @csrf
                  @method('PUT')
                  @foreach ($swap($i, $to) as $key)<input type="hidden" name="order[]" value="{{ $key }}">@endforeach
                  <button type="submit" class="btn btn--sm btn--secondary image-tile__move" title="{{ $label }}"><span aria-hidden="true">{{ $arrow }}</span><span class="sr-only">{{ $label }}: {{ $number }}</span></button>
                </form>
              @endforeach
            @endif
            <form method="post" action="{{ route('admin.images.destroy', $address + ['media' => $image->id]) }}" data-image-form data-confirm="Delete this {{ $thing }}?">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn--sm btn--danger-outline">Delete<span class="sr-only"> {{ $number }}</span></button>
            </form>
          </div>
          @endif
        </li>
      @endforeach
    </ul>
  @elseif ($builtIn !== null)
    <div class="image-tile">
      <span class="image-tile__picture"><img src="{{ asset($builtIn) }}" alt="" loading="lazy"></span>
      <span class="image-tile__info">Came with the website</span>
      @if ($may)
      <div class="image-tile__actions">
        <form method="post" action="{{ route('admin.images.clear', $address) }}" data-image-form data-confirm="Delete this {{ $thing }}?">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn--sm btn--danger-outline">Delete<span class="sr-only"> {{ $thing }}</span></button>
        </form>
      </div>
      @endif
    </div>
  @elseif ($fallback !== null)
    <div class="image-tile image-tile--fallback">
      <span class="image-tile__picture"><img src="{{ $fallback['url'] }}" alt="" loading="lazy"></span>
      <span class="image-tile__info">{{ $fallback['note'] }}</span>
    </div>
  @endif

  @if ($may)
  <form method="post" enctype="multipart/form-data" action="{{ route('admin.images.store', $address) }}" class="image-slot__upload" data-image-form data-image-drop @if ($images->isNotEmpty() && ! $place->multiple) hidden @endif>
    @csrf
    <input type="hidden" name="_slot" value="{{ $id }}">
    <input class="sr-only" id="{{ $id }}-new" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" @if ($place->multiple) multiple @endif required aria-describedby="{{ $id }}-help" data-image-file>
    <label class="btn btn--sm btn--secondary" for="{{ $id }}-new">{{ $place->multiple ? 'Add images' : ($builtIn === null ? 'Upload '.$thing : 'Replace') }}</label>
    <span class="image-slot__drop" aria-hidden="true">or drop {{ $place->multiple ? 'them' : 'it' }} here</span>
    <noscript><button type="submit" class="btn btn--sm btn--secondary">Upload</button></noscript>
  </form>
  <p class="settings-hint" id="{{ $id }}-help">{{ $place->hint }} JPG, PNG or WebP, up to {{ $settings->maxUploadLabel() }}, at least {{ $place->minWidth }} × {{ $place->minHeight }} px.</p>
  <p class="edit-field__error" role="alert" data-image-error>@if (old('_slot') === $id){{ $errors->first('images') ?: $errors->first('images.*') }}@endif</p>
  @elseif ($images->isEmpty() && $builtIn === null && $fallback === null)
  <p class="info__muted">No {{ $thing }}.</p>
  @endif
</div>
