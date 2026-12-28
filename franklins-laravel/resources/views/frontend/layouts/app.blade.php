{{-- Main layout: every customer page.
     Global scripts from the Settings page are printed here and nowhere else, so each field is on a page once. A page whose address is a
     private link (reset password, cancel a booking) sets the section "private_link": a tracking code would send that address to Google or Facebook. --}}
@use('App\Services\Settings\TrackingCodes')
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @sectionMissing('private_link')
    {!! $trackingCodes[TrackingCodes::HEAD] !!}
  @else
    <meta name="referrer" content="no-referrer">
  @endif
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="cart-url" content="{{ route('cart.add') }}">
  <title>@yield('title')</title>
  @stack('meta')
  <meta name="theme-color" content="#5A192C">
  <link rel="icon" href="{{ $siteImages->favicon() }}" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="{{ $siteImages->touchIcon() }}">
  <link rel="preload" href="{{ asset('assets/fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
  @stack('preload')
  <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}?v={{ filemtime(public_path('assets/css/styles.css')) }}">
  @stack('styles')
  <script src="{{ asset('assets/js/boot.js') }}"></script>
  <script src="{{ asset('assets/js/main.js') }}?v={{ filemtime(public_path('assets/js/main.js')) }}" defer></script>
  @stack('scripts')
  @stack('structured-data')
</head>
<body @hasSection('body_class') class="@yield('body_class')" @endif>
  @sectionMissing('private_link')
    {!! $trackingCodes[TrackingCodes::BODY_START] !!}
  @endif
  @include('frontend.partials.age-gate')

  @include('frontend.partials.sprite')

  <a class="skip-link" href="#main">Skip to main content</a>

  @if (request()->attributes->get(\App\Http\Middleware\ShowMaintenancePage::PREVIEW))
    <p class="maintenance-bar" role="status">Maintenance mode is on. Visitors see the maintenance page.</p>
  @endif

  @include('frontend.partials.header')

  @include('frontend.partials.category-strip')

  @yield('content')

  @include('frontend.partials.footer')

  @include('frontend.partials.menu')

  @stack('dialogs')

  @include('frontend.partials.toast')
  @sectionMissing('private_link')
    {!! $trackingCodes[TrackingCodes::BODY_END] !!}
  @endif
</body>
</html>
