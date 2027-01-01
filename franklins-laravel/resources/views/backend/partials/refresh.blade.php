{{-- "Updated 2:59 PM" and the button that loads the page again, or only its content where the page's script does that (AdminAjax.onRefresh). $label: "Refresh orders" --}}
<span class="refresh-meta">Updated {{ now(\App\Services\Settings\StoreSettings::timezone())->format('g:i A') }}</span>
<button type="button" class="btn btn--secondary btn--icon" data-refresh aria-label="{{ $label }}" title="Refresh">
  <x-backend.icon name="refresh" class="icon" />
</button>
