{{-- One claim. $c: App\Services\Account\CustomerClaims::details(). Read-only: customers change nothing here. --}}
@extends('frontend.account.layout')

@section('title', $c['title'].' | Franklin\'s Wine and Spirits')

@php($current = 'claims')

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

  <section class="panel account-card" aria-labelledby="c-notes">
    <h2 class="account-card__title" id="c-notes">Notes</h2>
    @if ($c['notes'] === [])
      <p>No notes yet.</p>
    @else
      <ul class="claim-notes" role="list">
        @foreach ($c['notes'] as $note)
          <li @class(['claim-note', 'claim-note--mine' => $note['mine']])>
            <strong>{{ $note['author'] }}</strong>
            <p class="claim-words">{{ $note['text'] }}</p>
            <small>{{ $note['time'] }}</small>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endsection
