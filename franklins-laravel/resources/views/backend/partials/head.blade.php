{{--
  <head> of every Admin Panel page. $css and $js: file names in public/assets/css and public/assets/js. A name with a slash is a
  library in public/assets/vendor, with its ending: "quill/quill.js".
--}}
@php($file = fn (string $name, string $type) => str_contains($name, '/') ? "assets/vendor/{$name}" : "assets/{$type}/{$name}.{$type}")
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title') · Store Admin</title>
  <link rel="icon" href="{{ $siteImages->favicon() }}" sizes="32x32" type="image/png">
  <link rel="preload" href="{{ asset('assets/fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
  @foreach ($css as $name)
    <link rel="stylesheet" href="{{ asset($file($name, 'css')) }}?v={{ filemtime(public_path($file($name, 'css'))) }}">
  @endforeach
  @foreach ($js as $name)
    <script src="{{ asset($file($name, 'js')) }}?v={{ filemtime(public_path($file($name, 'js'))) }}" defer></script>
  @endforeach
</head>
