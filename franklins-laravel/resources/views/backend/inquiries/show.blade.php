{{--
  One event inquiry or delivery claim. $i: InquiryDetails::for(). admin-inquiry.js sends the forms marked data-ajax in the
  background and replaces the data-part areas that changed. admin-order.css has the look of the cards, notes and dialog.
--}}
@use('App\Enums\InquiryNoteType')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-inquiries'], 'js' => ['admin-inquiry']])

@section('title', $i['title'])
@section('page_class', 'page--detail')

@section('content')
<div class="order-page" data-inquiry-page>
  @include('backend.partials.breadcrumbs', ['url' => $i['routes']['index'], 'label' => $i['claim'] ? 'Back to claims' : 'Back to inquiries'])

  <div class="inquiry-head" data-part="head">
    @include('backend.inquiries.partials.head')
  </div>

  <div class="detail-grid">
    <div class="stack">
      <section class="card" aria-labelledby="details-title">
        <h2 class="card__title" id="details-title">{{ $i['claim'] ? 'Claim details' : 'Event details' }}</h2>
        <dl class="info-grid">
          @foreach ($i['details'] as $label => $value)
            <div class="info"><dt class="info__label">{{ $label }}</dt><dd class="info__text">{{ $value }}</dd></div>
          @endforeach
        </dl>
        @if ($i['message'])
          <div class="info">
            <span class="info__label">{{ $i['messageLabel'] }}</span>
            <p class="info__text inquiry-words">{{ $i['message'] }}</p>
          </div>
        @endif
      </section>

      @if ($i['claim'])
        <section class="card" id="customer-notes" aria-labelledby="customer-notes-title">
          <div>
            <h2 class="card__title" id="customer-notes-title">Customer Notes <span class="pill pill--info">Customer sees these</span></h2>
            <p class="card__sub">For this customer: in My Account, and in the email when the claim is resolved or rejected. They don’t see who wrote a note.</p>
          </div>
          @include('backend.inquiries.partials.note-form', ['type' => InquiryNoteType::Customer, 'placeholder' => 'Write a note to the customer', 'button' => 'Add customer note', 'email' => 'Email it to the customer with the claim details'])
          <div data-part="notes-customer">
            @include('backend.inquiries.partials.notes-customer')
          </div>
        </section>

        <section class="card" id="admin-notes" aria-labelledby="admin-notes-title">
          <div>
            <h2 class="card__title" id="admin-notes-title">Admin Notes <span class="pill pill--neutral">Internal</span></h2>
            <p class="card__sub">Only staff see these. They are never shown or emailed to the customer.</p>
          </div>
          @include('backend.inquiries.partials.note-form', ['type' => InquiryNoteType::Admin, 'placeholder' => 'Write an internal note', 'button' => 'Add admin note', 'email' => null])
          <div data-part="notes-admin">
            @include('backend.inquiries.partials.notes-admin')
          </div>
        </section>
      @else
        <section class="card" id="notes" aria-labelledby="notes-title">
          <div>
            <h2 class="card__title" id="notes-title">Notes</h2>
            <p class="card__sub">Only staff see these notes, unless you email one to the customer.</p>
          </div>
          @include('backend.inquiries.partials.note-form', ['type' => null, 'placeholder' => 'Write a note', 'button' => 'Add note', 'email' => 'Email it to the customer with the inquiry details'])
          <div data-part="notes-admin">
            @include('backend.inquiries.partials.notes-admin')
          </div>
        </section>
      @endif

      @if ($i['claim'] && (Gate::allows('delivery-claims.manage') || $i['outcome']))
        <section class="card" id="outcome" aria-labelledby="outcome-title" data-part="outcome">
          @include('backend.inquiries.partials.outcome')
        </section>
      @endif

      <section class="card" aria-labelledby="history-title">
        <h2 class="card__title" id="history-title">History</h2>
        <div data-part="history">
          @include('backend.inquiries.partials.history')
        </div>
      </section>
    </div>

    <div class="stack">
      <section class="card card--first" aria-labelledby="customer-title">
        <div class="card__head">
          <h2 class="card__title" id="customer-title">Customer</h2>
          @if ($i['profileUrl'])<a class="card__link" href="{{ $i['profileUrl'] }}">View profile</a>@endif
        </div>
        <div class="person">
          <span class="person__avatar" aria-hidden="true">{{ $i['initials'] }}</span>
          <span class="person__text">
            <span class="person__name">{{ $i['name'] }}</span>
            @if ($i['claim'])<span class="person__meta">{{ $i['profileUrl'] ? 'Sees this claim in My Account' : 'Sent as a guest' }}</span>@endif
          </span>
        </div>
        <div class="contact">
          <a href="mailto:{{ $i['email'] }}"><x-backend.icon name="mail" />{{ $i['email'] }}</a>
          <a href="tel:+1{{ preg_replace('/\D/', '', $i['phone']) }}"><x-backend.icon name="phone" />{{ $i['phone'] }}</a>
        </div>
      </section>

      @if ($i['order'])
        <section class="card" aria-labelledby="order-title">
          <div class="card__head">
            <h2 class="card__title" id="order-title">Order</h2>
            @if ($i['order']['url'])<a class="card__link" href="{{ $i['order']['url'] }}">View order</a>@endif
          </div>
          <span class="info__strong col-typed">{{ $i['order']['number'] }}</span>
          @if ($i['order']['warning'])<p class="callout">{{ $i['order']['warning'] }}</p>@endif
        </section>
      @endif

      @if ($i['claim'])
        @can('delivery-claims.manage')
          @include('backend.inquiries.partials.notify')
        @endcan
      @endif
    </div>
  </div>
</div>

@can($i['module'].'.delete')
  <dialog class="dialog" id="delete-dialog" aria-labelledby="delete-title">
    <form method="post" action="{{ $i['routes']['destroy'] }}" class="dialog__form" data-once>
      @csrf
      @method('DELETE')
      <h2 class="card__title" id="delete-title">Delete {{ strtolower($i['title']) }}?</h2>
      <p>Its notes and history are deleted too{{ $i['claim'] ? ', and the customer no longer sees it in My Account' : '' }}. This can’t be undone.</p>
      <div class="dialog__actions">
        <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
        <button type="submit" class="btn btn--danger-outline">Delete</button>
      </div>
    </form>
  </dialog>
@endcan
@endsection
