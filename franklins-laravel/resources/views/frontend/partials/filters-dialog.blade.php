{{-- Filters drawer (phones and tablets). category.js moves the sidebar in here while it is open. --}}
<dialog class="drawer drawer--filters" id="filters-dialog" aria-labelledby="filters-dialog-title" data-filters-dialog>
  <div class="drawer__head">
    <p class="drawer__title" id="filters-dialog-title">Filters</p>
    <button class="icon-btn" type="button" data-filters-close>
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"></use></svg>
      <span class="visually-hidden">Close filters</span>
    </button>
  </div>
  <div class="drawer__body" data-filters-slot></div>
  <div class="drawer__foot">
    <button class="btn btn--outline" type="button" data-clear-all hidden>Clear all</button>
    <button class="btn btn--primary" type="button" data-filters-close>
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>
      <span>Show results</span>
    </button>
  </div>
</dialog>
