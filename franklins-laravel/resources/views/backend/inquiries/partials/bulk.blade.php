{{-- What can be done with the ticked rows (admin-inquiries.js). Shows once a row is ticked; the dialogs are in bulk-dialogs. --}}
@canany([$listing->module().'.manage', $listing->module().'.delete'])
<div class="bulk" data-bulk hidden>
  <span class="bulk__count" role="status"><strong data-selected-count>0</strong> selected</span>
  @can($listing->module().'.manage')
    <button type="button" class="btn btn--sm btn--primary" data-dialog-open="bulk-status-dialog">Update status</button>
  @endcan
  @can($listing->module().'.delete')
    <button type="button" class="btn btn--sm btn--danger-outline" data-dialog-open="bulk-delete-dialog">Delete</button>
  @endcan
  <button type="button" class="btn btn--sm btn--link" data-select-found></button>
  <button type="button" class="btn btn--sm btn--link" data-clear-selection>Clear</button>
</div>
@endcanany
