{{-- Finds permissions in the page itself (admin-roles.js), so it stays hidden without JavaScript. --}}
<div class="permission-search" data-permission-search hidden>
  <div class="filters__search">
    <x-backend.icon name="search" />
    <label for="permission-search" class="sr-only">Search permissions</label>
    <input id="permission-search" type="search" maxlength="60" placeholder="Search permissions" autocomplete="off">
  </div>
  <p class="settings-hint" role="status" data-permission-found></p>
</div>
