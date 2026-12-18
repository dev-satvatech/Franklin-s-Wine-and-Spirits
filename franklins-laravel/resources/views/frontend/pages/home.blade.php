{{-- Placeholder home page. Replaced by the converted index.html in Phase 4 (P057). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/img/favicon-32.png') }}" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}">
    <link rel="preload" href="{{ asset('assets/fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">
    <script src="{{ asset('assets/js/boot.js') }}"></script>
</head>
<body>
    <main class="container">
        <img src="{{ asset('assets/img/logo.webp') }}" alt="" width="229" height="80">
        <h1>{{ config('app.name') }}</h1>
        <p>The Laravel application is running with the site's stylesheet and font. The website pages are added in Phase 4.</p>
    </main>
</body>
</html>
