{{-- One claim. $c: App\Services\Account\CustomerClaims::details(). claim.js sends the note in the background. --}}
@extends('frontend.account.layout')

@section('title', $c['title'].' | Franklin\'s Wine and Spirits')

@php($current = 'claims')

@push('scripts')
  <script src="{{ asset('assets/js/claim.js') }}?v={{ filemtime(public_path('assets/js/claim.js')) }}" defer></script>
@endpush

@section('account')
  <a class="link-icon" href="{{ \App\Services\Account\AccountPage::url('claims') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>All claims</span></a>
  <h1 class="page-title">{{ $c['title'] }}</h1>
  <p class="order-head"><span>Sent {{ $c['sentAt'] }}</span> <span class="order-status order-status--{{ $c['statusKey'] }}">{{ $c['status'] }}</span></p>

  @if ($c['outcome'])
    <section class="panel account-card claim-outcome" aria-labelledby="c-outcome">
      <h2 class="account-card__title" id="c-outcome">{{ $c['outcomeTitle'] }}</h2>
      <p class="claim-words">{{ $c['outcome'] }}</p>
    </section>
  @endif

  <section class="panel account-card" aria-labelledby="c-details">
    <h2 class="account-card__title" id="c-details">Claim details</h2>
    <dl class="account-facts account-facts--wide">
      @foreach ($c['details'] as $label => $value)
        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
      @endforeach
      <div><dt>{{ $c['messageLabel'] }}</dt><dd class="claim-words">{{ $c['message'] }}</dd></div>
    </dl>
  </section>

  <section class="panel account-card" id="claim-notes" aria-labelledby="c-notes">
    <h2 class="account-card__title" id="c-notes">Notes</h2>
    <div data-claim-notes>
      @include('frontend.account.claims.notes', ['notes' => $c['notes']])
    </div>
    @if ($c['canWrite'])
      <form class="claim-note-form" method="post" action="{{ $c['notesUrl'] }}" novalidate data-claim-note-form>
        @csrf
        <p class="claim-note-form__status" role="status" data-claim-note-status @if (! session('note_status')) hidden @endif>{{ session('note_status') }}</p>
        <div class="field-wrap">
          <label class="field-wrap__label" for="claim-note">Add a note</label>
          <textarea class="field field--area" id="claim-note" name="note" rows="4" maxlength="2000" required aria-describedby="claim-note-error" @error('note') aria-invalid="true" @enderror>{{ old('note') }}</textarea>
          <p class="field-wrap__error" id="claim-note-error" @if (! $errors->has('note')) hidden @endif>{{ $errors->first('note') }}</p>
        </div>
        <label class="check">
          <input type="checkbox" name="email_copy" value="1" @checked(old('email_copy'))>
          <span>Email me a copy with the claim details</span>
        </label>
        <button class="btn btn--primary" type="submit">Add note</button>
      </form>
    @endif
  </section>
@endsection
