{{-- <head> of every Admin Panel page. $css and $js: file names in public/assets/css and public/assets/js. --}}
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title') · Store Admin</title>
  <link rel="icon" href="{{ asset('assets/img/favicon-32.png') }}" sizes="32x32" type="image/png">
  <link rel="preload" href="{{ asset('assets/fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
  @foreach ($css as $file)
    <link rel="stylesheet" href="{{ asset("assets/css/{$file}.css") }}?v={{ filemtime(public_path("assets/css/{$file}.css")) }}">
  @endforeach
  @foreach ($js as $file)
    <script src="{{ asset("assets/js/{$file}.js") }}?v={{ filemtime(public_path("assets/js/{$file}.js")) }}" defer></script>
  @endforeach
</head>
