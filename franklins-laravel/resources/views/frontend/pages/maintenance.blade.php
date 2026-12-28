{{--
    Shown instead of every customer page while maintenance mode is on (ShowMaintenancePage). Without the main layout: its header,
    menu and footer only lead to pages that are closed. $page: MaintenanceMode::page().
--}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $page['title'] }} | {{ $store['name'] }}</title>
  <meta name="theme-color" content="#5A192C">
  <link rel="icon" href="{{ $siteImages->favicon() }}" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="{{ $siteImages->touchIcon() }}">
  <link rel="preload" href="{{ asset('assets/fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}?v={{ filemtime(public_path('assets/css/styles.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/maintenance.css') }}?v={{ filemtime(public_path('assets/css/maintenance.css')) }}">
</head>
<body class="maintenance">
  @include('frontend.partials.sprite')

  @php($logo = $siteImages->logo())
  <main class="maintenance__card">
    <img class="maintenance__logo" src="{{ $logo['url'] }}" alt="{{ $store['name'] }}" width="{{ $logo['width'] }}" height="{{ $logo['height'] }}">
    <h1 class="maintenance__title">{{ $page['title'] }}</h1>
    <div class="maintenance__text">
      @foreach ($page['paragraphs'] as $paragraph)
        <p>{!! nl2br(e($paragraph)) !!}</p>
      @endforeach
    </div>
    @if ($page['email'] !== '' || $page['phone'] !== '')
      <div class="maintenance__contact">
        <h2 class="maintenance__contact-title">Contact us</h2>
        <ul class="maintenance__links" role="list">
          @if ($page['phone'] !== '')
            <li><a class="maintenance__link" href="tel:{{ $page['phone_href'] }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg><span>{{ $page['phone'] }}</span></a></li>
          @endif
          @if ($page['email'] !== '')
            <li><a class="maintenance__link" href="mailto:{{ $page['email'] }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-mail"></use></svg><span>{!! str_replace('@', '@<wbr>', e($page['email'])) !!}</span></a></li>
          @endif
        </ul>
      </div>
    @endif
  </main>
</body>
</html>
