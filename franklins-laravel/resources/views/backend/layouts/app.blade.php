{{--
  Admin Panel layout for every signed-in page: side menu, top bar and content. Kept apart from the customer
  layouts: it never loads the customer site's CSS or scripts. A page passes the extra files it needs:
  @extends('backend.layouts.app', ['css' => ['admin-orders'], 'js' => ['admin-orders']])
--}}
<!DOCTYPE html>
<html lang="en">
@include('backend.partials.head', ['css' => ['admin', ...($css ?? [])], 'js' => ['admin', 'admin-ajax', 'admin-search', 'admin-notifications', ...($js ?? [])]])
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="app" id="app">

  @include('backend.partials.sidebar')
  <div class="scrim" data-nav-close></div>

  <div class="content">
    @include('backend.partials.header')

    <main id="main" class="page @yield('page_class')">
      @include('backend.partials.announcements')
      @include('backend.partials.messages')
      @yield('content')
    </main>
    {{-- Messages from admin-ajax.js. --}}
    <div class="toast-stack" data-toasts aria-live="polite"></div>
  </div>
</div>
</body>
</html>
