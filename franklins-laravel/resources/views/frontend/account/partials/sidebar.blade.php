{{-- My Account sidebar (a compact menu on phones). $current: the tab to mark, on pages other than /account. --}}
@php
  $icons = [
      'dashboard' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
      'orders' => '<path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
      'account-details' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
      'addresses' => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
      'wishlist' => '<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7a4.3 4.3 0 0 1 7.5 2.8C19.5 15.4 12 20 12 20z"/>',
  ];
@endphp
<nav class="account-nav" aria-label="Your account">
  <ul class="account-nav__list" role="list">
    @foreach (\App\Services\Account\AccountPage::TABS as $tab => $label)
      <li>
        <a class="account-nav__link" href="{{ \App\Services\Account\AccountPage::url($tab) }}" data-tab="{{ $tab }}" @if (($current ?? null) === $tab) aria-current="page" @endif>
          <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24">{!! $icons[$tab] !!}</svg>
          <span>{{ $label }}</span>
        </a>
      </li>
    @endforeach
    <li>
      <form method="post" action="{{ route('logout') }}" data-confirm="Log out?" data-confirm-text="You will need to sign in again to see your account.">
        @csrf
        <button class="account-nav__link" type="submit">
          <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M10 4H6a1.5 1.5 0 0 0-1.5 1.5v13A1.5 1.5 0 0 0 6 20h4M15 8l4 4-4 4M19 12H9.5"/></svg>
          <span>Logout</span>
        </button>
      </form>
    </li>
  </ul>
  @if ($store['google_review_url'] !== '')
    <a class="account-nav__review" href="{{ $store['google_review_url'] }}" target="_blank" rel="noopener noreferrer">
      <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M12 4l2.4 5 5.6.7-4.1 3.8 1.1 5.5-5-2.8-5 2.8 1.1-5.5L4 9.7 9.6 9z"/></svg>
      <span>Write a Google Review<span class="visually-hidden"> (opens in a new tab)</span></span>
    </a>
  @endif
</nav>
