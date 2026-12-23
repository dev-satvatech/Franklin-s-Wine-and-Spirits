{{-- The cards of one load. $notifications --}}
@foreach ($notifications as $notification)
  @php($published = $notification->site_notification_published_at->timezone(\App\Services\Settings\StoreSettings::timezone()))
  <li class="news-card">
    @if ($notification->imageUrl())
      <img class="news-card__image" src="{{ $notification->imageUrl() }}" alt="" width="800" height="450" loading="lazy">
    @endif
    <div class="news-card__body">
      <p class="news-card__date"><time datetime="{{ $published->toDateString() }}">{{ $published->format('F j, Y') }}</time></p>
      <h2 class="news-card__title" tabindex="-1">{{ $notification->site_notification_title }}</h2>
      <p class="news-card__text">{!! nl2br(e($notification->site_notification_body)) !!}</p>
      @if ($notification->link())
        <a class="news-card__link" href="{{ $notification->link() }}">Learn more<span class="visually-hidden">: {{ $notification->site_notification_title }}</span></a>
      @endif
    </div>
  </li>
@endforeach
