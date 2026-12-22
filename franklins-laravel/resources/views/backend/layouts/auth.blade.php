{{-- Admin Panel layout for signed-out pages (sign in): logo, card and footer, no menu. --}}
<!DOCTYPE html>
<html lang="en">
@include('backend.partials.head', ['css' => ['admin-login'], 'js' => ['admin-login']])
<body>
  <div class="auth">
    <main class="auth__main">
      <a href="{{ route('admin.login') }}" class="brand" aria-label="Franklin's Wine and Spirits admin home" style="color: inherit; text-decoration: none;">
        <img class="brand__logo" src="{{ asset('assets/img/admin/franklins-logo.png') }}" alt="Franklin's Wine and Spirits" width="220" height="72">
      </a>

      @yield('content')
    </main>

    @include('backend.partials.footer')
  </div>
</body>
</html>
