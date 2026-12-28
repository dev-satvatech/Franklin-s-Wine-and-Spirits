{{-- The signed-in person in the top bar, and their menu. Goes inside <details data-user-menu>. Drawn again when My Profile is saved. $admin --}}
@php($initials = mb_strtoupper(mb_substr($admin->user_first_name, 0, 1).mb_substr($admin->user_last_name, 0, 1)))
<summary class="user">
  <span class="user__avatar" aria-hidden="true">{{ $initials }}</span>
  <span class="user__text">
    <span class="user__name">{{ $admin->fullName() }}</span>
    <span class="user__role">{{ $admin->staffRoleLabel() }}</span>
  </span>
  <x-backend.icon name="chevron-right" class="user__arrow" />
</summary>
<div class="user-menu__list">
  {{-- Small screens have no room for the name in the top bar. --}}
  <p class="user-menu__who"><strong>{{ $admin->fullName() }}</strong><span>{{ $admin->staffRoleLabel() }}</span></p>
  <a href="{{ route('admin.profile.show') }}" @if (request()->routeIs('admin.profile.show')) aria-current="page" @endif><x-backend.icon name="user" class="icon" />My Profile</a>
  <form method="post" action="{{ route('admin.logout') }}">
    @csrf
    <button type="submit"><x-backend.icon name="sign-out" class="icon" />Logout</button>
  </form>
</div>
