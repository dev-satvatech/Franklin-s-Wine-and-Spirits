<aside class="sidebar" id="sidebar" aria-label="Main navigation">
  <a href="{{ route('admin.dashboard') }}" class="brand">
    <img class="brand__logo" src="{{ asset('assets/img/admin/franklins-logo.png') }}" alt="Franklin's Wine and Spirits" width="122" height="40">
  </a>

  @include('backend.partials.navigation')

  <div class="user">
    <span class="user__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($admin->user_first_name, 0, 1).mb_substr($admin->user_last_name, 0, 1)) }}</span>
    <span class="user__text">
      <span class="user__name">{{ $admin->user_first_name }} {{ $admin->user_last_name }}</span>
      <span class="user__role">{{ $admin->isAdmin() ? 'Admin' : 'Shop manager' }}</span>
    </span>
    <form method="post" action="{{ route('admin.logout') }}">
      @csrf
      <button type="submit" class="btn btn--ghost" aria-label="Sign out" title="Sign out">
        <x-backend.icon name="sign-out" class="icon" />
      </button>
    </form>
  </div>
</aside>
