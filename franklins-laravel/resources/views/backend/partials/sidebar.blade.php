<aside class="sidebar" id="sidebar" aria-label="Main navigation">
  <a href="{{ route('admin.dashboard') }}" class="brand">
    <img class="brand__logo" src="{{ $siteImages->adminLogo() }}" alt="Franklin's Wine and Spirits" width="122" height="40">
  </a>

  @include('backend.partials.navigation')
</aside>
