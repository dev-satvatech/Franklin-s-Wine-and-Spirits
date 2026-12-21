{{--
  Backend (admin) base layout: placeholder only (P024).
  No admin pages or routes exist yet. The admin panel's look, navigation and tools wait for the admin
  requirements (D012, D013). It is kept separate from the customer layouts on purpose, and it never
  loads the customer site's scripts.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@hasSection('title')@yield('title') | @endif{{ 'Admin | '.config('app.name') }}</title>
  <link rel="icon" href="{{ asset('assets/img/favicon-32.png') }}" sizes="32x32" type="image/png">
  @stack('styles')
</head>
<body>
  <a href="#main">Skip to main content</a>

  <header>
    <p>{{ config('app.name') }} admin</p>
  </header>

  <main id="main">
    @yield('content')
  </main>

  @stack('scripts')
</body>
</html>
