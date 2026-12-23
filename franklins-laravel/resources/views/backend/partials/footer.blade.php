<footer class="auth__footer">
  <span>© {{ now(\App\Services\Settings\StoreSettings::timezone())->year }} {{ config('store.name') }}</span>
  <nav aria-label="Footer">
    <a role="link" aria-disabled="true" title="Coming later">Help</a>
    <a role="link" aria-disabled="true" title="Coming later">Privacy</a>
  </nav>
</footer>
