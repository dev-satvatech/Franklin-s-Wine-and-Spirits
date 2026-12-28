{{-- Resolving or rejecting a claim, with the reason the customer reads. Drawn again after a status change. --}}
@use('App\Enums\InquiryStatus')
<div>
  <h2 class="card__title" id="outcome-title">Resolution or rejection reason</h2>
  @can('delivery-claims.manage')
  <p class="card__sub">Resolving or rejecting emails it to the customer with the claim details and the customer notes. Changing only the reason later sends no email.</p>
  @foreach ([InquiryStatus::Resolved, InquiryStatus::Rejected] as $status)
    @php($template = \App\Enums\EmailTemplate::forClaimStatus($status))
    @unless (app(\App\Services\Emails\EmailTemplates::class)->enabled($template))
      <p class="card__sub"><strong>The email “{{ $template->label() }}” is switched off, so it is not sent.</strong></p>
    @endunless
  @endforeach
  @endcan
</div>
@can('delivery-claims.manage')
<form method="post" action="{{ $i['routes']['status'] }}" class="note-form note-form--last" data-ajax="outcome" novalidate>
  @csrf
  <label for="suggestion" class="sr-only">Suggested response</label>
  <select id="suggestion" class="input-select" data-suggestions>
    <option value="">Suggested responses…</option>
    @foreach ([InquiryStatus::Resolved, InquiryStatus::Rejected] as $status)
      <optgroup label="{{ $status->label() }}">
        @foreach ($status->suggestedReasons() as $text)
          <option value="{{ $text }}">{{ $text }}</option>
        @endforeach
      </optgroup>
    @endforeach
  </select>
  <label for="reason" class="sr-only">Reason</label>
  <textarea id="reason" name="reason" rows="3" maxlength="2000" placeholder="Choose a suggested response or write your own" required>{{ old('reason', $i['outcome']) }}</textarea>
  <div class="inquiry-row inquiry-row--end">
    @foreach ([InquiryStatus::Resolved, InquiryStatus::Rejected] as $status)
      <button type="submit" name="status" value="{{ $status->value }}" class="btn {{ $status === InquiryStatus::Resolved ? 'btn--primary' : 'btn--danger-outline' }}">{{ $i['status'] === $status ? 'Save reason' : $status->action().' claim' }}</button>
    @endforeach
  </div>
</form>
@else
<p class="info__text inquiry-words">{{ $i['outcome'] }}</p>
@endcan
