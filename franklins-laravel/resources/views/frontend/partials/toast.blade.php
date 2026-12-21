{{-- Toast for cart messages. A message the server flashed after a redirect (status or error) is shown by main.js. --}}
<div class="toast" role="status" aria-live="polite" data-toast></div>
@if ((session('status') || session('error')) && ! View::hasSection('inline_flash'))
  <p class="visually-hidden" data-flash>{{ session('error') ?? session('status') }}</p>
@endif
