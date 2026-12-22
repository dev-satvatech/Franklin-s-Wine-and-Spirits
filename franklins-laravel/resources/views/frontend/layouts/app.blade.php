{{-- Main layout: every customer page except checkout and confirmation. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="cart-url" content="{{ route('cart.add') }}">
  <title>@yield('title')</title>
  @stack('meta')
  <meta name="theme-color" content="#5A192C">
  <link rel="icon" href="{{ asset('assets/img/favicon-32.png') }}" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}">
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
  @include('frontend.partials.sprite')

  <a class="skip-link" href="#main">Skip to main content</a>

  @include('frontend.partials.header')

  @include('frontend.partials.category-strip')

  @yield('content')

  @include('frontend.partials.footer')

  @include('frontend.partials.menu')

  @stack('dialogs')

  @include('frontend.partials.toast')
</body>
</html>
