@use('App\Http\Requests\Backend\Storefront\HomeBannerRequest')
@use('App\Models\HomeBanner')
{{-- $banners: HomeBanners::managed(). Dragging and the arrows are in admin-banners.js, the other buttons in admin-notifications.js. --}}
@if ($banners->isEmpty())
  <div class="empty">
    <strong>No banners yet</strong>
    <span>The home page starts with the products until you add one.</span>
  </div>
@else
  @if ($banners->doesntContain('home_banner_is_active', true))
    <p class="banner-note">All banners are switched off, so the home page shows no slider.</p>
  @endif
  <form method="post" action="{{ route('admin.pages.banners.reorder') }}" data-banner-order hidden>
    @csrf
    @method('PUT')
  </form>
  <ol class="banner-list" data-banner-list>
    @foreach ($banners as $banner)
      @php
        $on = $banner->home_banner_is_active;
        $bytes = $banner->imageBytes();
      @endphp
      <li @class(['banner-row', 'is-off' => ! $on]) data-banner="{{ $banner->getKey() }}">
        <div class="banner-row__move">
          <button type="button" class="btn btn--ghost" data-move="-1" aria-label="Move up: {{ $banner->home_banner_alt }}" @disabled($loop->first)><svg viewBox="0 0 24 24" class="icon" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg></button>
          <span class="banner-row__handle" data-drag title="Drag to change the order" aria-hidden="true"><svg viewBox="0 0 24 24" class="icon" fill="currentColor"><circle cx="9" cy="6" r="1.7"/><circle cx="15" cy="6" r="1.7"/><circle cx="9" cy="12" r="1.7"/><circle cx="15" cy="12" r="1.7"/><circle cx="9" cy="18" r="1.7"/><circle cx="15" cy="18" r="1.7"/></svg></span>
          <button type="button" class="btn btn--ghost" data-move="1" aria-label="Move down: {{ $banner->home_banner_alt }}" @disabled($loop->last)><svg viewBox="0 0 24 24" class="icon" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
        </div>
        <img class="banner-row__image" src="{{ $banner->imageUrl() }}" alt="" width="256" height="80" draggable="false">
        <div class="banner-row__text">
          <span class="cell-strong">{{ Str::limit($banner->home_banner_alt, 110) }}</span>
          <span>Link: @if ($banner->link())<a href="{{ $banner->link() }}" target="_blank" rel="noopener">{{ Str::limit($banner->home_banner_url, 60) }}</a>@else none @endif</span>
          <span>
            {{ $banner->getFirstMedia(HomeBanner::IMAGE) === null ? 'Image from the website’s design' : ($banner->home_banner_use_original ? 'Original image' : 'Optimized WebP') }}@if ($bytes), {{ Number::fileSize($bytes) }}@endif{{ $banner->imageUrl(HomeBanner::PHONE_IMAGE) ? '. Has a phone image' : '. No phone image' }}
          </span>
          @if ($bytes > HomeBannerRequest::RECOMMENDED_IMAGE * 1024)
            <span class="banner-row__warning">Larger than the recommended {{ HomeBannerRequest::RECOMMENDED_IMAGE }} KB, so the home page loads slower.</span>
          @endif
        </div>
        <div class="banner-row__actions">
          <form method="post" action="{{ route($on ? 'admin.pages.banners.disable' : 'admin.pages.banners.enable', $banner) }}" data-live-form>
            @csrf
            <button type="submit" class="switch" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="Show on the home page: {{ $banner->home_banner_alt }}">
              <span>{{ $on ? 'Enabled' : 'Disabled' }}</span>
              <span class="switch__track" aria-hidden="true"></span>
            </button>
          </form>
          <a class="btn btn--sm btn--secondary" href="{{ route('admin.pages.banners.edit', $banner) }}" aria-label="Edit: {{ $banner->home_banner_alt }}">Edit</a>
          <form method="post" action="{{ route('admin.pages.banners.destroy', $banner) }}" data-live-form data-confirm="Delete the banner “{{ Str::limit($banner->home_banner_alt, 60) }}”?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn--sm btn--secondary" aria-label="Delete: {{ $banner->home_banner_alt }}">Delete</button>
          </form>
        </div>
      </li>
    @endforeach
  </ol>
@endif
