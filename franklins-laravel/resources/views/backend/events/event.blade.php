{{-- Adding or editing an event. $event, $copy: the event a new one is copied from, $rsvpOn; not on a new event: $rsvps, $toTell --}}
@use('App\Enums\StoreEventType')
@use('App\Models\StoreEvent')
@use('App\Services\Events\StoreEvents')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'quill/quill.snow.css', 'admin-catalog', 'admin-media', 'admin-events'], 'js' => ['quill/quill.js', 'admin-editor', 'admin-media', 'admin-catalog', 'admin-events']])

@php($new = ! $event->exists)
@section('title', $new ? 'Add event' : $event->store_event_title)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.events.index'), 'label' => 'Back to events'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add event', 'meta' => $copy ? 'A copy of “'.$copy->store_event_title.'”. Choose its new date.' : 'It stays hidden from the website while it is a draft.'])
  @includeUnless($new, 'backend.events.partials.head')
</div>
@unless ($new)
  <div data-part="tell">@include('backend.events.partials.tell')</div>
@endunless

<div class="detail-grid">
  <div class="stack">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Event</h2>
    <form method="post" action="{{ $new ? route('admin.events.store') : route('admin.events.update', $event) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      @if ($copy)<input type="hidden" name="copy_of" value="{{ $copy->getKey() }}">@endif
      <x-backend.editable :can="$new ? 'events.create' : 'events.edit'" :button="$new ? 'Add event' : 'Save changes'">
        <div class="settings-fields">
          <x-backend.field name="store_event_title" label="Title" wide required maxlength="255" :value="$event->store_event_title" />
          <x-backend.field name="store_event_type" label="Type" :options="StoreEventType::options()" :value="$event->store_event_type->value" />
          <div data-part="status">@include('backend.events.partials.status')</div>
          <x-backend.field name="store_event_starts_at" label="Starts" type="datetime-local" required :value="$event->store_event_starts_at ? $event->startsLocal()->format('Y-m-d\TH:i') : null" hint="In the store’s time zone." />
          <x-backend.field name="store_event_ends_at" label="Ends" required type="datetime-local" :value="$event->endsLocal()?->format('Y-m-d\TH:i')" />
          <x-backend.field name="store_event_location" label="Event Location" required wide maxlength="255" :value="$event->place()" />
          <x-backend.field name="store_event_price" label="Price per person ($)" optional type="number" min="0" step="0.01" inputmode="decimal" :value="$event->store_event_price" hint="Empty: no price is shown. 0: “Free”. It is paid at the store, not on the website." />
          <x-backend.field name="store_event_slug" label="Slug" :optional="$new" :required="! $new" maxlength="150" spellcheck="false" :value="$event->store_event_slug" :hint="$new ? 'The address on the website. Empty: made from the title and the date.' : 'The address on the website. Old links stop working when it changes.'" />
          <x-backend.field name="store_event_summary" label="Short summary" optional type="textarea" rows="2" maxlength="300" :value="$event->store_event_summary" hint="In the list of events, for example what is being poured." />
          <x-backend.field name="store_event_description" label="Description" optional type="textarea" rows="6" maxlength="20000" :value="$event->store_event_description" data-rich-text hint="On the event’s own page." />
        </div>

        <h3 class="form-part">Booking</h3>
        @unless ($rsvpOn)<p class="settings-hint">Booking is switched off for the whole website in the Settings tab, so no event shows the form now.</p>@endunless
        <div class="settings-fields">
          <x-backend.status-switch name="store_event_rsvp_enabled" label="Take bookings" yes="Yes" no="No" wide :value="(int) $event->store_event_rsvp_enabled" hint="Shows the booking form on the event’s page until the event starts." />
          <x-backend.field name="store_event_capacity" label="Event Seats Count" optional type="number" min="1" :max="StoreEvent::MAX_SEATS" inputmode="numeric" :value="$event->store_event_capacity" hint="Empty: no limit." />
          <x-backend.field name="store_event_rsvp_max_guests" label="Max Seats per Booking" optional type="number" min="1" :max="StoreEvent::MAX_SEATS" inputmode="numeric" :value="$event->store_event_rsvp_max_guests" hint="Max Event Seats Count" />
        </div>
      </x-backend.editable>
    </form>
  </section>
  @unless ($new)
    <div data-part="guests">@include('backend.events.partials.guests')</div>
  @endunless
  </div>

  <div class="stack">
  @if ($copy?->getFirstMedia('image'))
    <section class="card" aria-labelledby="images-title"><h2 class="card__title" id="images-title">Image</h2><p class="info__muted">The image is copied too. You can change it after you save.</p></section>
  @else
    @include('backend.catalog.partials.images-card', ['module' => 'events', 'model' => $event, 'title' => 'Image'])
  @endif
  @unless ($new)
  @can('events.create')
  <section class="card" aria-labelledby="copy-title">
    <h2 class="card__title" id="copy-title">Hold it again</h2>
    <p class="settings-text">Makes a new draft with the same details and image. You choose the new date.</p>
    <a class="btn btn--secondary btn--block" href="{{ route('admin.events.create', ['copy' => $event->getKey()]) }}">Duplicate event</a>
  </section>
  @endcan
  <div data-part="cancel">@include('backend.events.partials.cancel')</div>
  <div data-event-delete>
  @include('backend.catalog.partials.delete-card', [
    'can' => 'events.delete', 'url' => route('admin.events.destroy', $event), 'noun' => 'event', 'name' => $event->store_event_title,
    'blocked' => $rsvps->isNotEmpty() ? StoreEvents::DELETE_BLOCKED : null,
    'note' => 'It has no bookings. Its image is deleted too.',
  ])
  </div>
  @endunless
  </div>
</div>
@endsection
