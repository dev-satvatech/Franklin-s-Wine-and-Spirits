{{-- $listing, $route: "admin.event-inquiries" or "admin.delivery-claims" --}}
@php
  $noun = $listing->noun();
  $claims = $noun === 'claim';
@endphp
@can($listing->module().'.manage')
<dialog class="dialog" id="bulk-status-dialog" aria-labelledby="bulk-status-title">
  <form method="post" action="{{ route($route.'.bulk.status') }}" class="dialog__form" data-bulk-form="Update" data-failed="No status was changed" novalidate>
    @csrf
    <h2 class="card__title" id="bulk-status-title" data-title="Update {n}"></h2>
    <p data-elsewhere hidden></p>
    <div class="edit-field">
      <label for="bulk-status">New status</label>
      <select id="bulk-status" name="status" required>
        @foreach ($listing->statuses() as $status)
          <option value="{{ $status->value }}" @if ($claims && $status->needsReason()) data-reason @endif>{{ $status->label() }}</option>
        @endforeach
      </select>
    </div>
    @if ($claims)
      <div class="edit-field" data-reason-field hidden>
        <label for="bulk-reason">Reason <span>(the customer of every selected claim reads it)</span></label>
        @foreach ($listing->statuses() as $status)
          @continue(! $status->needsReason())
          <select data-suggestions="{{ $status->value }}" aria-label="Suggested response" hidden>
            <option value="">Suggested responses…</option>
            @foreach ($status->suggestedReasons() as $text)
              <option>{{ $text }}</option>
            @endforeach
          </select>
        @endforeach
        <textarea id="bulk-reason" name="reason" rows="3" maxlength="2000" placeholder="Choose a suggested response or write your own"></textarea>
      </div>
      <p>Claims that already have the new status keep the reason they have. Pending, On hold and Spam remove it.</p>
    @endif
    <p>{{ $claims ? 'Resolved and Rejected email each customer the claim, the reason and the customer notes, for up to '.$listing::MAX_EMAILED.' claims at a time. The other statuses send no email.' : 'The customers are not emailed about it.' }}</p>
    @if ($claims)
  @foreach ([\App\Enums\InquiryStatus::Resolved, \App\Enums\InquiryStatus::Rejected] as $status)
    @php($template = \App\Enums\EmailTemplate::forClaimStatus($status))
    @unless (app(\App\Services\Emails\EmailTemplates::class)->enabled($template))
      <p class="card__sub"><strong>The email “{{ $template->label() }}” is switched off, so it is not sent.</strong></p>
    @endunless
  @endforeach
    @endif
    <span class="edit-field__error" role="alert" data-bulk-error></span>
    <div class="dialog__actions">
      <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
      <button type="submit" class="btn btn--primary">Update</button>
    </div>
  </form>
</dialog>
@endcan

@can($listing->module().'.delete')
  <dialog class="dialog" id="bulk-delete-dialog" aria-labelledby="bulk-delete-title">
    <form method="post" action="{{ route($route.'.bulk.destroy') }}" class="dialog__form" data-bulk-form="Delete" data-failed="Nothing was deleted">
      @csrf
      @method('DELETE')
      <h2 class="card__title" id="bulk-delete-title" data-title="Delete {n}?"></h2>
      <p data-elsewhere hidden></p>
      <p>Their notes and history are deleted too{{ $claims ? ', and customers no longer see them in My Account' : '' }}. This can’t be undone.</p>
      <span class="edit-field__error" role="alert" data-bulk-error></span>
      <div class="dialog__actions">
        <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
        <button type="submit" class="btn btn--danger-outline">Delete</button>
      </div>
    </form>
  </dialog>
@endcan
