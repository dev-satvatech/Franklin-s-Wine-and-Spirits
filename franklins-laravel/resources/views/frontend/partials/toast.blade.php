{{-- Toast for cart messages. A message the server flashed after a redirect (status or error) is shown by main.js. --}}
<div class="toast" role="status" aria-live="polite" data-toast></div>
@if ((session('status') || session('error')) && ! View::hasSection('inline_flash'))
  <p class="visually-hidden" data-flash>{{ session('error') ?? session('status') }}</p>
@endif
{{-- Shown in the toast when a signed-out shopper chooses a wishlist heart (askLogin in main.js). --}}
<template data-toast-login>
  <span>Login required to add items to your wishlist.</span>
  <a class="toast__link" href="{{ route('login') }}">Login</a>
  <button class="toast__close" type="button" aria-label="Dismiss message"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
</template>
